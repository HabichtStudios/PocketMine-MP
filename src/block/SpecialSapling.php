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

namespace pocketmine\block;

use pocketmine\block\utils\StaticSupportTrait;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\event\block\StructureGrowEvent;
use pocketmine\item\Fertilizer;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\utils\Random;
use pocketmine\world\generator\object\CherryTree;
use pocketmine\world\generator\object\PaleOakTree;
use pocketmine\world\generator\object\PoplarTree;
use function mt_rand;

/**
 * Saplings which grow trees that aren't part of {@link \pocketmine\world\generator\object\TreeType}.
 */
class SpecialSapling extends Flowable{
	use StaticSupportTrait;

	protected bool $ready = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->bool($this->ready);
	}

	public function isReady() : bool{ return $this->ready; }

	/** @return $this */
	public function setReady(bool $ready) : self{
		$this->ready = $ready;
		return $this;
	}

	private function canBeSupportedAt(Block $block) : bool{
		$below = $block->getSide(Facing::DOWN);
		return $below->hasTypeTag(BlockTypeTags::DIRT) || $below->hasTypeTag(BlockTypeTags::MUD);
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($item instanceof Fertilizer && $this->grow($player)){
			$item->pop();
			return true;
		}

		return false;
	}

	public function ticksRandomly() : bool{
		return true;
	}

	public function onRandomTick() : void{
		$world = $this->position->getWorld();
		if($world->getFullLightAt($this->position->getFloorX(), $this->position->getFloorY(), $this->position->getFloorZ()) >= 8 && mt_rand(1, 7) === 1){
			if($this->ready){
				$this->grow(null);
			}else{
				$this->ready = true;
				$world->setBlock($this->position, $this);
			}
		}
	}

	/**
	 * Returns the north-west corner of the 2x2 square of saplings this sapling is part of, or null if there is none.
	 */
	private function findSquare() : ?Vector3{
		$world = $this->position->getWorld();
		foreach([0, -1] as $dx){
			foreach([0, -1] as $dz){
				$corner = $this->position->add($dx, 0, $dz);
				foreach([[0, 0], [1, 0], [0, 1], [1, 1]] as [$x, $z]){
					if(!$world->getBlock($corner->add($x, 0, $z))->hasSameTypeId($this)){
						continue 2;
					}
				}
				return $corner;
			}
		}
		return null;
	}

	private function grow(?Player $player) : bool{
		$random = new Random(mt_rand());
		$origin = $this->position->asVector3();
		if($this->getTypeId() === BlockTypeIds::PALE_OAK_SAPLING){
			//pale oaks only grow from four saplings
			$origin = $this->findSquare();
			if($origin === null){
				return false;
			}
		}
		$tree = match($this->getTypeId()){
			BlockTypeIds::CHERRY_SAPLING => new CherryTree(),
			BlockTypeIds::PALE_OAK_SAPLING => new PaleOakTree(),
			default => new PoplarTree(match(mt_rand(0, 2)){
				0 => VanillaBlocks::RED_POPLAR_LEAVES(),
				1 => VanillaBlocks::ORANGE_POPLAR_LEAVES(),
				default => VanillaBlocks::YELLOW_POPLAR_LEAVES()
			})
		};
		$transaction = $tree->getBlockTransaction($this->position->getWorld(), $origin->getFloorX(), $origin->getFloorY(), $origin->getFloorZ(), $random);
		if($transaction === null){
			return false;
		}

		$ev = new StructureGrowEvent($this, $transaction, $player);
		$ev->call();
		return !$ev->isCancelled() && $transaction->apply();
	}

	public function getFuelTime() : int{
		return 100;
	}
}
