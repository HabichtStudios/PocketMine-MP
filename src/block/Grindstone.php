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

use pocketmine\block\utils\GrindstoneAttachment;
use pocketmine\block\utils\HorizontalFacing;
use pocketmine\block\utils\HorizontalFacingTrait;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\block\inventory\GrindstoneInventory;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;

class Grindstone extends Transparent implements HorizontalFacing{
	use HorizontalFacingTrait{
		HorizontalFacingTrait::describeBlockOnlyState as private describeHorizontalFacingTrait;
	}

	protected GrindstoneAttachment $attachment = GrindstoneAttachment::STANDING;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->enum($this->attachment);
		$w->horizontalFacing($this->facing);
	}

	public function getAttachment() : GrindstoneAttachment{ return $this->attachment; }

	/** @return $this */
	public function setAttachment(GrindstoneAttachment $attachment) : self{
		$this->attachment = $attachment;
		return $this;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($face === Facing::UP || $face === Facing::DOWN){
			$this->attachment = $face === Facing::UP ? GrindstoneAttachment::STANDING : GrindstoneAttachment::HANGING;
			if($player !== null){
				$this->facing = Facing::opposite($player->getHorizontalFacing());
			}
		}else{
			$this->attachment = GrindstoneAttachment::SIDE;
			$this->facing = $face;
		}
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		$player?->setCurrentWindow(new GrindstoneInventory($this->position));
		return true;
	}
}
