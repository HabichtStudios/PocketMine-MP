<?php

/*
 *
 *  ____            _        _   __  __ _                  __  __ ____
 * |  _ \ ___   ___| | _____| |_|  \/  (_)_ __   ___      |  \/  |  _ \
 * | |_) / _ \ / __| |/ / _ \ __| |\/| | | '_ \ / _ \_____| |\/| | |_) |
 * |  __/ (_) | (__|   <  __/ |_| |  | | | | | |  __/_____| |  | |  __/
 * |_|   \___/ \___|_|\_\___|\__|_|  |_|_|_| |_|\___|     |_|  |_|_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author PocketMine Team
 * @link http://www.pocketmine.net/
 *
 *
 */

declare(strict_types=1);

namespace pocketmine\world\generator\object;

use pocketmine\block\Block;
use pocketmine\block\Leaves;
use pocketmine\block\MangrovePropagule;
use pocketmine\block\SpecialSapling;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Axis;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;
use pocketmine\world\ChunkManager;
use pocketmine\world\World;
use function array_values;

/**
 * Base class for trees with branches and irregular canopies. Subclasses describe the shape by placing logs and leaves,
 * which are then checked and turned into a BlockTransaction.
 */
abstract class ShapedTree extends Tree{
	/** Leaves further away from a log than this would decay */
	private const MAX_LEAF_DISTANCE = 5;

	/**
	 * @var Vector3[]
	 * @phpstan-var array<int, Vector3>
	 */
	private array $logs = [];
	/** @var int[] axis of each log */
	private array $axes = [];
	/**
	 * @var Vector3[]
	 * @phpstan-var array<int, Vector3>
	 */
	private array $leaves = [];

	public function __construct(Block $trunkBlock, Block $leafBlock, protected int $trunkWidth = 1){
		parent::__construct($trunkBlock, $leafBlock);
	}

	/** Picks the random trunk height for the next tree. */
	abstract protected function pickHeight(Random $random) : int;

	/** Places the logs and leaves of the tree using addLog(), addBranch() and addLeaves(). */
	abstract protected function shape(Vector3 $base, int $height, Random $random) : void;

	/** Adds anything which isn't a log or a leaf, after the tree itself. */
	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{

	}

	public function getBlockTransaction(ChunkManager $world, int $x, int $y, int $z, Random $random) : ?BlockTransaction{
		$height = $this->pickHeight($random);
		//only the lower part of the trunk needs to be free, everything else grows around obstacles
		for($yy = 0; $yy <= $height; ++$yy){
			for($xx = 0; $xx < $this->trunkWidth; ++$xx){
				for($zz = 0; $zz < $this->trunkWidth; ++$zz){
					if(!$world->isInWorld($x + $xx, $y + $yy, $z + $zz) || !$this->canOverride($world->getBlockAt($x + $xx, $y + $yy, $z + $zz))){
						return null;
					}
				}
			}
		}

		$this->logs = $this->axes = $this->leaves = [];
		$base = new Vector3($x, $y, $z);
		$this->shape($base, $height, $random);

		$transaction = new BlockTransaction($world);
		foreach($this->logs as $hash => $pos){
			$this->replace($world, $transaction, $pos, $this->getLog($this->axes[$hash]));
		}
		foreach(array_values($this->getSupportedLeaves()) as $pos){
			$this->replace($world, $transaction, $pos, $this->leafBlock);
		}
		$this->decorate($base, $height, $random, $transaction);

		return $transaction;
	}

	private function replace(ChunkManager $world, BlockTransaction $transaction, Vector3 $pos, Block $block) : void{
		[$x, $y, $z] = [$pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ()];
		if($world->isInWorld($x, $y, $z) && $this->canOverride($transaction->fetchBlockAt($x, $y, $z))){
			$transaction->addBlockAt($x, $y, $z, $block);
		}
	}

	private function getLog(int $axis) : Block{
		$log = clone $this->trunkBlock;
		if($log instanceof \pocketmine\block\utils\PillarRotation){
			$log->setAxis($axis);
		}
		return $log;
	}

	/**
	 * Returns the leaves which are connected closely enough to a log.
	 *
	 * @return Vector3[]
	 */
	private function getSupportedLeaves() : array{
		$result = [];
		$current = $this->logs;
		for($distance = 1; $distance <= self::MAX_LEAF_DISTANCE; ++$distance){
			$next = [];
			foreach($current as $pos){
				foreach(Facing::ALL as $side){
					$neighbour = $pos->getSide($side);
					$hash = self::hash($neighbour);
					if(isset($this->leaves[$hash]) && !isset($result[$hash])){
						$result[$hash] = $next[$hash] = $neighbour;
					}
				}
			}
			$current = $next;
		}
		return $result;
	}

	private static function hash(Vector3 $pos) : int{
		return World::blockHash($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ());
	}

	protected function addLog(Vector3 $pos, int $axis = Axis::Y) : void{
		$hash = self::hash($pos);
		$this->logs[$hash] = $pos;
		$this->axes[$hash] = $axis;
	}

	/** Places the trunk, which is $trunkWidth blocks wide. */
	protected function addTrunk(Vector3 $base, int $from, int $to) : void{
		for($y = $from; $y < $to; ++$y){
			for($x = 0; $x < $this->trunkWidth; ++$x){
				for($z = 0; $z < $this->trunkWidth; ++$z){
					$this->addLog($base->add($x, $y, $z));
				}
			}
		}
	}

	/**
	 * Places a horizontal branch and returns the position of its last log.
	 */
	protected function addBranch(Vector3 $start, int $facing, int $length, int $rise = 0) : Vector3{
		$axis = Facing::axis($facing);
		$pos = $start;
		for($i = 0; $i < $length; ++$i){
			$pos = $pos->getSide($facing);
			$this->addLog($pos, $axis);
		}
		for($i = 0; $i < $rise; ++$i){
			$pos = $pos->up();
			$this->addLog($pos);
		}
		return $pos;
	}

	/**
	 * Places a round layer of leaves with a ragged edge.
	 */
	protected function addLeaves(Vector3 $center, int $radius, Random $random, int $width = 1) : void{
		$offset = ($width - 1) / 2;
		$limit = ($radius + $offset) ** 2;
		for($x = -$radius; $x <= $radius + $width - 1; ++$x){
			for($z = -$radius; $z <= $radius + $width - 1; ++$z){
				$distance = ($x - $offset) ** 2 + ($z - $offset) ** 2;
				if($distance > $limit + 1 || ($radius > 0 && $distance > $limit - 1 && $random->nextBoundedInt(2) === 0)){
					continue;
				}
				$pos = $center->add($x, 0, $z);
				$this->leaves[self::hash($pos)] = $pos;
			}
		}
	}

	protected function randomFacing(Random $random) : int{
		return Facing::HORIZONTAL[$random->nextBoundedInt(4)];
	}

	protected function canOverride(Block $block) : bool{
		return $block instanceof SpecialSapling || $block instanceof MangrovePropagule || parent::canOverride($block);
	}

	protected function placeDirt(Vector3 $base, BlockTransaction $transaction) : void{
		for($x = 0; $x < $this->trunkWidth; ++$x){
			for($z = 0; $z < $this->trunkWidth; ++$z){
				$transaction->addBlockAt($base->getFloorX() + $x, $base->getFloorY() - 1, $base->getFloorZ() + $z, VanillaBlocks::DIRT());
			}
		}
	}
}
