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

use function min;
use pocketmine\math\Facing;
use pocketmine\math\AxisAlignedBB;
use pocketmine\entity\Entity;
use pocketmine\block\utils\SupportType;
use pocketmine\block\utils\FallableTrait;
use pocketmine\block\utils\Fallable;
use pocketmine\world\BlockTransaction;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\data\runtime\RuntimeDataDescriber;

class Scaffolding extends Transparent implements Fallable{
	use FallableTrait{
		onNearbyBlockChange as private startFalling;
	}

	private const MAX_STABILITY = 7;

	protected bool $bottom = false;
	protected int $stability = 0;
	protected bool $stabilityCheck = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->bool($this->bottom);
		$w->boundedIntAuto(0, 7, $this->stability);
		$w->bool($this->stabilityCheck);
	}

	public function isBottom() : bool{ return $this->bottom; }

	/** @return $this */
	public function setBottom(bool $bottom) : self{
		$this->bottom = $bottom;
		return $this;
	}

	public function getStability() : int{ return $this->stability; }

	/** @return $this */
	public function setStability(int $stability) : self{
		if($stability < 0 || $stability > 7){
			throw new \InvalidArgumentException("Stability must be in range 0 ... 7");
		}
		$this->stability = $stability;
		return $this;
	}

	public function isStabilityCheck() : bool{ return $this->stabilityCheck; }

	/** @return $this */
	public function setStabilityCheck(bool $stabilityCheck) : self{
		$this->stabilityCheck = $stabilityCheck;
		return $this;
	}

	public function getFlameEncouragement() : int{
		return 60;
	}

	public function getFlammability() : int{
		return 20;
	}

	public function canClimb() : bool{
		return true;
	}

	public function hasEntityCollision() : bool{
		return true;
	}

	public function onEntityInside(Entity $entity) : bool{
		$entity->resetFallDistance();
		return true;
	}

	protected function recalculateCollisionBoxes() : array{
		return [AxisAlignedBB::one()->trim(Facing::DOWN, 14 / 16)];
	}

	public function getSupportType(int $facing) : SupportType{
		return $facing === Facing::UP ? SupportType::FULL : SupportType::NONE;
	}

	/**
	 * Returns the horizontal distance to the nearest supported scaffolding column.
	 */
	private function calculateStability() : int{
		$below = $this->getSide(Facing::DOWN);
		if($below instanceof Scaffolding){
			return $below->stability;
		}
		if($below->getSupportType(Facing::UP) === SupportType::FULL){
			return 0;
		}
		$result = self::MAX_STABILITY;
		foreach(Facing::HORIZONTAL as $side){
			$neighbour = $this->getSide($side);
			if($neighbour instanceof Scaffolding){
				$result = min($result, $neighbour->stability + 1);
			}
		}
		return $result;
	}

	private function updateStability() : bool{
		$stability = $this->calculateStability();
		$bottom = $stability > 0 && !$this->getSide(Facing::DOWN) instanceof Scaffolding;
		$changed = $stability !== $this->stability || $bottom !== $this->bottom;
		$this->stability = $stability;
		$this->bottom = $bottom;
		return $changed;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($blockClicked instanceof Scaffolding && $face !== Facing::DOWN){
			$world = $blockClicked->position->getWorld();
			$top = $blockClicked->position->asVector3();
			while($world->isInWorld($top->getFloorX(), $top->getFloorY() + 1, $top->getFloorZ()) && $world->getBlock($top->up()) instanceof Scaffolding){
				$top = $top->up();
			}
			$target = $world->getBlock($top->up());
			if(!$world->isInWorld($target->position->getFloorX(), $target->position->getFloorY(), $target->position->getFloorZ()) || !$target->canBeReplaced()){
				return false;
			}
			$blockReplace = $target;
		}
		$this->position = $blockReplace->position;
		$this->updateStability();
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function onNearbyBlockChange() : void{
		$changed = $this->updateStability();
		if($this->stability >= self::MAX_STABILITY && $this->getSide(Facing::DOWN)->canBeReplaced()){
			$this->startFalling();
		}elseif($changed){
			$this->position->getWorld()->setBlock($this->position, $this);
		}
	}

	public function getFuelTime() : int{
		return 50;
	}
}
