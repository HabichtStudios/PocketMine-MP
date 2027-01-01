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

use pocketmine\block\tile\Shelf as TileShelf;
use pocketmine\block\utils\HorizontalFacing;
use pocketmine\block\utils\HorizontalFacingTrait;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\Axis;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;
use function max;
use function min;

class Shelf extends Transparent implements HorizontalFacing{
	use HorizontalFacingTrait{
		HorizontalFacingTrait::describeBlockOnlyState as private describeHorizontalFacingTrait;
	}

	protected bool $powered = false;
	protected int $poweredType = 0;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->horizontalFacing($this->facing);
		$w->bool($this->powered);
		$w->boundedIntAuto(0, 3, $this->poweredType);
	}

	public function isPowered() : bool{ return $this->powered; }

	/** @return $this */
	public function setPowered(bool $powered) : self{
		$this->powered = $powered;
		return $this;
	}

	public function getPoweredType() : int{ return $this->poweredType; }

	/** @return $this */
	public function setPoweredType(int $poweredType) : self{
		if($poweredType < 0 || $poweredType > 3){
			throw new \InvalidArgumentException("PoweredType must be in range 0 ... 3");
		}
		$this->poweredType = $poweredType;
		return $this;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($player !== null){
			$this->facing = Facing::opposite($player->getHorizontalFacing());
		}
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($player === null || $face !== $this->facing){
			return false;
		}
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if(!$tile instanceof TileShelf){
			$tile = new TileShelf($world, $this->position);
			$world->addTile($tile);
		}

		$x = Facing::axis($face) === Axis::X ? $clickVector->z : $clickVector->x;
		if(Facing::isPositive(Facing::rotateY($face, true))){
			$x = 1 - $x;
		}
		$slot = max(0, min(2, (int) ($x * 3)));

		//swap the held stack with the clicked slot
		$stored = $tile->getItem($slot);
		$tile->setItem($slot, $item);
		$item->pop($item->getCount());
		$returnedItems[] = $stored;

		$world->setBlock($this->position, $this);
		return true;
	}

	public function getFlameEncouragement() : int{
		return $this->isNetherWood() ? 0 : 30;
	}

	public function getFlammability() : int{
		return $this->isNetherWood() ? 0 : 20;
	}

	private function isNetherWood() : bool{
		$typeId = $this->getTypeId();
		return $typeId === BlockTypeIds::CRIMSON_SHELF || $typeId === BlockTypeIds::WARPED_SHELF;
	}

	public function getFuelTime() : int{
		return $this->isNetherWood() ? 0 : 300;
	}
}
