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
use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\block\Water;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

class MangroveTree extends ShapedTree{
	/** @var Vector3[] */
	private array $roots = [];

	public function __construct(){
		parent::__construct(VanillaBlocks::MANGROVE_LOG(), VanillaBlocks::MANGROVE_LEAVES());
	}

	/** Height of the trunk, including the part standing on roots */
	protected function pickHeight(Random $random) : int{
		//about one in seven trees is a tall one
		return $random->nextBoundedInt(7) === 0 ? $random->nextRange(9, 13) : $random->nextRange(5, 9);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		$this->roots = [];
		$lift = $random->nextRange(1, 3);
		$this->addTrunk($base, $lift, $height);
		for($y = 0; $y < $lift; ++$y){
			$this->roots[] = $base->add(0, $y, 0);
		}

		//arching stilt roots
		foreach(Facing::HORIZONTAL as $side){
			if($random->nextBoundedInt(5) === 0){
				continue;
			}
			$pos = $base->add(0, $lift, 0)->getSide($side);
			$this->roots[] = $pos;
			$reach = $random->nextRange(0, 2);
			for($i = 0; $i < $reach; ++$i){
				$pos = $pos->getSide($side)->down();
				$this->roots[] = $pos->up();
				$this->roots[] = $pos;
			}
			//roots continue downwards until they hit the ground
			for($i = 0; $i < $lift + 3; ++$i){
				$pos = $pos->down();
				$this->roots[] = $pos;
			}
		}

		$this->addCrown($base->add(0, $height - 1, 0), $random);
		$facing = $this->randomFacing($random);
		$branches = $random->nextRange(1, 3);
		for($i = 0; $i < $branches; ++$i){
			$start = $base->add(0, $random->nextRange($lift + 1, $height - 1), 0);
			$end = $this->addBranch($start, $facing, $random->nextRange(1, 3), $random->nextRange(0, 2));
			$this->addCrown($end, $random);
			$facing = Facing::rotateY($facing, true);
		}
	}

	private function addCrown(Vector3 $top, Random $random) : void{
		$this->addLeaves($top, 2, $random);
		$this->addLeaves($top->up(), 2, $random);
		$this->addLeaves($top->up(2), 1, $random);
		for($i = 0; $i < 4; ++$i){
			$this->addLeaves($top->add($random->nextRange(-2, 2), -1, $random->nextRange(-2, 2)), 0, $random);
		}
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		//the propagule itself is replaced by roots or air
		$transaction->addBlock($base, VanillaBlocks::AIR());
		foreach($this->roots as $pos){
			[$x, $y, $z] = [$pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ()];
			$block = $transaction->fetchBlockAt($x, $y, $z);
			if($block->getTypeId() === BlockTypeIds::MUD){
				$transaction->addBlockAt($x, $y, $z, VanillaBlocks::MUDDY_MANGROVE_ROOTS());
			}elseif($this->canRootReplace($block)){
				$transaction->addBlockAt($x, $y, $z, VanillaBlocks::MANGROVE_ROOTS());
			}
		}

		$leaves = [];
		foreach($transaction->getBlocks() as [$x, $y, $z, $block]){
			if($block->getTypeId() === BlockTypeIds::MANGROVE_LEAVES){
				$leaves[] = [$x, $y, $z];
			}
		}
		foreach($leaves as [$x, $y, $z]){
			if($random->nextBoundedInt(8) === 0 && $transaction->fetchBlockAt($x, $y - 1, $z)->getTypeId() === BlockTypeIds::AIR){
				$transaction->addBlockAt($x, $y - 1, $z, VanillaBlocks::MANGROVE_PROPAGULE()->setHanging(true)->setStage($random->nextRange(0, 4)));
			}
		}
	}

	private function canRootReplace(Block $block) : bool{
		return $block instanceof Water || $this->canOverride($block);
	}
}
