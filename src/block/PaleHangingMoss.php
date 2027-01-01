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

use pocketmine\block\utils\BlockEventHelper;
use pocketmine\item\Fertilizer;
use pocketmine\math\Facing;
use pocketmine\world\BlockTransaction;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\data\runtime\RuntimeDataDescriber;

class PaleHangingMoss extends Flowable{
	protected bool $tip = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->bool($this->tip);
	}

	public function isTip() : bool{ return $this->tip; }

	/** @return $this */
	public function setTip(bool $tip) : self{
		$this->tip = $tip;
		return $this;
	}

	public function getFlameEncouragement() : int{
		return 15;
	}

	public function getFlammability() : int{
		return 100;
	}

	private function canBeSupportedAt(Block $block) : bool{
		$above = $block->getSide(Facing::UP);
		return $above->hasSameTypeId($this) || $above instanceof Leaves || $above->getSupportType(Facing::DOWN)->hasCenterSupport();
	}

	public function canBePlacedAt(Block $blockReplace, Vector3 $clickVector, int $face, bool $isClickedBlock) : bool{
		return $this->canBeSupportedAt($blockReplace) && parent::canBePlacedAt($blockReplace, $clickVector, $face, $isClickedBlock);
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		$this->tip = true;
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function onNearbyBlockChange() : void{
		$world = $this->position->getWorld();
		if(!$this->canBeSupportedAt($this)){
			$world->useBreakOn($this->position);
			return;
		}
		$tip = !$this->getSide(Facing::DOWN)->hasSameTypeId($this);
		if($tip !== $this->tip){
			$world->setBlock($this->position, $this->setTip($tip));
		}
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if(!$item instanceof Fertilizer){
			return false;
		}
		$below = $this->getSide(Facing::DOWN);
		while($below->hasSameTypeId($this)){
			$below = $below->getSide(Facing::DOWN);
		}
		$pos = $below->getPosition();
		if($below->getTypeId() !== BlockTypeIds::AIR || !$pos->getWorld()->isInWorld($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ())){
			return false;
		}
		if(BlockEventHelper::grow($below, (clone $this)->setTip(true), $player)){
			$item->pop();
		}
		return true;
	}

	public function getDrops(Item $item) : array{
		return ($item->getBlockToolType() & BlockToolType::SHEARS) !== 0 ? $this->getDropsForCompatibleTool($item) : [];
	}
}
