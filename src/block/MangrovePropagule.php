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

use function mt_rand;
use pocketmine\world\generator\object\MangroveTree;
use pocketmine\utils\Random;
use pocketmine\event\block\StructureGrowEvent;
use pocketmine\block\utils\BlockEventHelper;
use pocketmine\item\Fertilizer;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\block\utils\StaticSupportTrait;
use pocketmine\math\Facing;
use pocketmine\data\runtime\RuntimeDataDescriber;

class MangrovePropagule extends Flowable{
	use StaticSupportTrait;

	protected bool $hanging = false;
	protected int $stage = 0;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->bool($this->hanging);
		$w->boundedIntAuto(0, 4, $this->stage);
	}

	public function isHanging() : bool{ return $this->hanging; }

	/** @return $this */
	public function setHanging(bool $hanging) : self{
		$this->hanging = $hanging;
		return $this;
	}

	public function getStage() : int{ return $this->stage; }

	/** @return $this */
	public function setStage(int $stage) : self{
		if($stage < 0 || $stage > 4){
			throw new \InvalidArgumentException("Stage must be in range 0 ... 4");
		}
		$this->stage = $stage;
		return $this;
	}

	private function canBeSupportedAt(Block $block) : bool{
		if($this->hanging){
			return $block->getSide(Facing::UP)->getTypeId() === BlockTypeIds::MANGROVE_LEAVES;
		}
		$below = $block->getSide(Facing::DOWN);
		return $below->hasTypeTag(BlockTypeTags::DIRT) || $below->hasTypeTag(BlockTypeTags::MUD) || $below->getTypeId() === BlockTypeIds::CLAY;
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if(!$item instanceof Fertilizer){
			return false;
		}
		if($this->stage < 4){
			if(BlockEventHelper::grow($this, (clone $this)->setStage($this->stage + 1), $player)){
				$item->pop();
			}
		}elseif(!$this->hanging && $this->growTree($player)){
			$item->pop();
		}
		return true;
	}

	public function ticksRandomly() : bool{
		return !$this->hanging || $this->stage < 4;
	}

	public function onRandomTick() : void{
		if(mt_rand(1, 7) !== 1){
			return;
		}
		if($this->stage < 4){
			BlockEventHelper::grow($this, (clone $this)->setStage($this->stage + 1), null);
		}elseif(!$this->hanging){
			$this->growTree(null);
		}
	}

	private function growTree(?Player $player) : bool{
		$random = new Random(mt_rand());
		$position = $this->position;
		$transaction = (new MangroveTree())->getBlockTransaction($position->getWorld(), $position->getFloorX(), $position->getFloorY(), $position->getFloorZ(), $random);
		if($transaction === null){
			return false;
		}
		$ev = new StructureGrowEvent($this, $transaction, $player);
		$ev->call();
		return !$ev->isCancelled() && $transaction->apply();
	}
}
