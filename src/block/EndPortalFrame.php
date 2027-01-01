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

use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\block\utils\FacesOppositePlacingPlayerTrait;
use pocketmine\block\utils\HorizontalFacing;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use function array_push;

class EndPortalFrame extends Opaque implements HorizontalFacing{
	use FacesOppositePlacingPlayerTrait;

	protected bool $eye = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->horizontalFacing($this->facing);
		$w->bool($this->eye);
	}

	public function hasEye() : bool{ return $this->eye; }

	/** @return $this */
	public function setEye(bool $eye) : self{
		$this->eye = $eye;
		return $this;
	}

	public function getLightLevel() : int{
		return 1;
	}

	protected function recalculateCollisionBoxes() : array{
		return [AxisAlignedBB::one()->trim(Facing::UP, 3 / 16)];
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($this->eye || $item->getTypeId() !== ItemTypeIds::ENDER_EYE){
			return false;
		}
		$item->pop();
		$this->position->getWorld()->setBlock($this->position, $this->setEye(true));
		$this->tryOpenPortal();
		return true;
	}

	/**
	 * Fills the portal if this frame completes a ring of twelve frames with eyes around a 3x3 area.
	 */
	private function tryOpenPortal() : void{
		//positions of the twelve frames relative to the center of the portal
		$ring = [];
		foreach([-1, 0, 1] as $i){
			array_push($ring, [$i, -2], [$i, 2], [-2, $i], [2, $i]);
		}

		$world = $this->position->getWorld();
		foreach($ring as [$offsetX, $offsetZ]){
			$center = $this->position->subtract($offsetX, 0, $offsetZ);
			foreach($ring as [$x, $z]){
				$frame = $world->getBlock($center->add($x, 0, $z));
				if(!$frame instanceof EndPortalFrame || !$frame->eye){
					continue 2;
				}
			}
			foreach([-1, 0, 1] as $x){
				foreach([-1, 0, 1] as $z){
					$world->setBlock($center->add($x, 0, $z), VanillaBlocks::END_PORTAL());
				}
			}
			return;
		}
	}
}
