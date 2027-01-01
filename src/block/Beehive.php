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

use pocketmine\item\VanillaItems;
use pocketmine\item\Shears;
use pocketmine\item\ItemTypeIds;
use pocketmine\block\utils\HorizontalFacing;
use pocketmine\block\utils\HorizontalFacingTrait;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;

class Beehive extends Opaque implements HorizontalFacing{
	use HorizontalFacingTrait{
		HorizontalFacingTrait::describeBlockOnlyState as private describeHorizontalFacingTrait;
	}

	protected int $honeyLevel = 0;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->horizontalFacing($this->facing);
		$w->boundedIntAuto(0, 5, $this->honeyLevel);
	}

	public function getHoneyLevel() : int{ return $this->honeyLevel; }

	/** @return $this */
	public function setHoneyLevel(int $honeyLevel) : self{
		if($honeyLevel < 0 || $honeyLevel > 5){
			throw new \InvalidArgumentException("HoneyLevel must be in range 0 ... 5");
		}
		$this->honeyLevel = $honeyLevel;
		return $this;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($player !== null){
			$this->facing = Facing::opposite($player->getHorizontalFacing());
		}
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function getFlameEncouragement() : int{
		return 5;
	}

	public function getFlammability() : int{
		return 20;
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($this->honeyLevel < 5){
			return false;
		}
		$world = $this->position->getWorld();
		if($item instanceof Shears){
			$item->applyDamage(1);
			$world->dropItem($this->position->add(0.5, 0.5, 0.5), VanillaItems::HONEYCOMB()->setCount(3));
		}elseif($item->getTypeId() === ItemTypeIds::GLASS_BOTTLE){
			$item->pop();
			$returnedItems[] = VanillaItems::HONEY_BOTTLE();
		}else{
			return false;
		}
		$world->setBlock($this->position, $this->setHoneyLevel(0));
		return true;
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		//bee nests are only obtainable with silk touch, crafted beehives always drop
		return $this->getTypeId() === BlockTypeIds::BEE_NEST ? [] : parent::getDropsForCompatibleTool($item);
	}

	public function isAffectedBySilkTouch() : bool{
		return true;
	}
}
