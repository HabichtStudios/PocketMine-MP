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

use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityDamageByBlockEvent;
use pocketmine\entity\Living;
use pocketmine\entity\Entity;
use pocketmine\math\Facing;
use pocketmine\math\AxisAlignedBB;
use pocketmine\entity\object\FallingBlock;
use pocketmine\block\utils\SupportType;
use pocketmine\block\utils\FallableTrait;
use pocketmine\block\utils\Fallable;
use pocketmine\world\BlockTransaction;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\block\utils\DripstoneThickness;
use pocketmine\data\runtime\RuntimeDataDescriber;

class PointedDripstone extends Transparent implements Fallable{
	use FallableTrait{
		onNearbyBlockChange as private startFalling;
	}

	protected DripstoneThickness $thickness = DripstoneThickness::TIP;
	protected bool $hanging = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->enum($this->thickness);
		$w->bool($this->hanging);
	}

	public function getThickness() : DripstoneThickness{ return $this->thickness; }

	/** @return $this */
	public function setThickness(DripstoneThickness $thickness) : self{
		$this->thickness = $thickness;
		return $this;
	}

	public function isHanging() : bool{ return $this->hanging; }

	/** @return $this */
	public function setHanging(bool $hanging) : self{
		$this->hanging = $hanging;
		return $this;
	}

	private function getTipFace() : int{
		return $this->hanging ? Facing::DOWN : Facing::UP;
	}

	private function isSameColumn(Block $block) : bool{
		return $block instanceof PointedDripstone && $block->hanging === $this->hanging;
	}

	private function canBeSupportedAt(Block $block) : bool{
		$baseFace = Facing::opposite($this->getTipFace());
		$base = $block->getSide($baseFace);
		return $this->isSameColumn($base) || $base->getSupportType(Facing::opposite($baseFace))->hasCenterSupport();
	}

	private function calculateThickness() : DripstoneThickness{
		$tipFace = $this->getTipFace();
		$next = $this->getSide($tipFace);
		if(!$this->isSameColumn($next)){
			return $next instanceof PointedDripstone ? DripstoneThickness::MERGE : DripstoneThickness::TIP;
		}
		if(!$this->isSameColumn($next->getSide($tipFace))){
			return DripstoneThickness::FRUSTUM;
		}
		return $this->isSameColumn($this->getSide(Facing::opposite($tipFace))) ? DripstoneThickness::MIDDLE : DripstoneThickness::BASE;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		$this->position = $blockReplace->position;
		$preferred = $face === Facing::DOWN;
		foreach([$preferred, !$preferred] as $hanging){
			$this->hanging = $hanging;
			if($this->canBeSupportedAt($this)){
				$this->thickness = $this->calculateThickness();
				return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
			}
		}
		return false;
	}

	public function onNearbyBlockChange() : void{
		$world = $this->position->getWorld();
		if(!$this->canBeSupportedAt($this)){
			if($this->hanging && $this->getSide(Facing::DOWN)->canBeReplaced()){
				$this->startFalling();
			}else{
				$world->useBreakOn($this->position);
			}
			return;
		}
		$thickness = $this->calculateThickness();
		if($thickness !== $this->thickness){
			$world->setBlock($this->position, $this->setThickness($thickness));
		}
	}

	public function onHitGround(FallingBlock $blockEntity) : bool{
		//stalactites shatter on impact
		$blockEntity->getWorld()->dropItem($blockEntity->getPosition(), $this->asItem());
		return false;
	}

	public function getFallDamagePerBlock() : float{
		return 2.0;
	}

	public function getMaxFallDamage() : float{
		return 40.0;
	}

	protected function recalculateCollisionBoxes() : array{
		return [AxisAlignedBB::one()->contract(5 / 16, 0, 5 / 16)];
	}

	public function getSupportType(int $facing) : SupportType{
		return SupportType::NONE;
	}

	public function onEntityLand(Entity $entity) : ?float{
		if($entity instanceof Living && !$this->hanging && $this->thickness === DripstoneThickness::TIP){
			$damage = $entity->getFallDistance() * 2 - 2;
			if($damage > 0){
				$entity->attack(new EntityDamageByBlockEvent($this, $entity, EntityDamageEvent::CAUSE_FALL, $damage));
			}
		}
		return null;
	}
}
