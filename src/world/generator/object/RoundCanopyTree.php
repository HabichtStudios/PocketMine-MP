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
use pocketmine\block\SpecialSapling;
use pocketmine\block\VanillaBlocks;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;
use pocketmine\world\ChunkManager;

/**
 * Tree with a straight trunk and a canopy made of round layers of leaves.
 */
abstract class RoundCanopyTree extends Tree{
	/** Width of the trunk on both horizontal axes */
	protected int $trunkWidth = 1;

	public function __construct(Block $trunkBlock, Block $leafBlock, int $treeHeight, private int $randomHeight){
		parent::__construct($trunkBlock, $leafBlock, $treeHeight);
	}

	/**
	 * Returns the leaf radius of each canopy layer, indexed by the height relative to the top of the trunk.
	 *
	 * @return int[]
	 * @phpstan-return array<int, int>
	 */
	abstract protected function getCanopyLayers() : array;

	public function canPlaceObject(ChunkManager $world, int $x, int $y, int $z, Random $random) : bool{
		for($yy = 0; $yy < $this->treeHeight + $this->randomHeight + 1; ++$yy){
			for($xx = 0; $xx < $this->trunkWidth; ++$xx){
				for($zz = 0; $zz < $this->trunkWidth; ++$zz){
					if(!$this->canOverride($world->getBlockAt($x + $xx, $y + $yy, $z + $zz))){
						return false;
					}
				}
			}
		}

		return true;
	}

	public function getBlockTransaction(ChunkManager $world, int $x, int $y, int $z, Random $random) : ?BlockTransaction{
		if(!$this->canPlaceObject($world, $x, $y, $z, $random)){
			return null;
		}

		$height = $this->treeHeight + $random->nextBoundedInt($this->randomHeight + 1);
		$transaction = new BlockTransaction($world);
		for($xx = 0; $xx < $this->trunkWidth; ++$xx){
			for($zz = 0; $zz < $this->trunkWidth; ++$zz){
				$transaction->addBlockAt($x + $xx, $y - 1, $z + $zz, VanillaBlocks::DIRT());
				for($yy = 0; $yy < $height; ++$yy){
					$transaction->addBlockAt($x + $xx, $y + $yy, $z + $zz, $this->trunkBlock);
				}
			}
		}

		//center of the canopy, which is between the logs for thick trunks
		$offset = ($this->trunkWidth - 1) / 2;
		foreach($this->getCanopyLayers() as $layer => $radius){
			$reach = $radius + $this->trunkWidth - 1;
			for($xx = -$radius; $xx <= $reach; ++$xx){
				for($zz = -$radius; $zz <= $reach; ++$zz){
					if(($xx - $offset) ** 2 + ($zz - $offset) ** 2 > ($radius + $offset) ** 2 + 1){
						continue;
					}
					if(!$transaction->fetchBlockAt($x + $xx, $y + $height + $layer, $z + $zz)->isSolid()){
						$transaction->addBlockAt($x + $xx, $y + $height + $layer, $z + $zz, $this->leafBlock);
					}
				}
			}
		}
		$this->decorate($x, $y + $height, $z, $random, $transaction);

		return $transaction;
	}

	/**
	 * Called after trunk and canopy were placed, with the position above the top of the trunk.
	 */
	protected function decorate(int $x, int $topY, int $z, Random $random, BlockTransaction $transaction) : void{

	}

	protected function canOverride(Block $block) : bool{
		return $block instanceof SpecialSapling || parent::canOverride($block);
	}
}
