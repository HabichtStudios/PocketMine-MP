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
use pocketmine\entity\Living;
use pocketmine\entity\Entity;
use pocketmine\math\Facing;
use pocketmine\math\AxisAlignedBB;
use pocketmine\block\utils\SupportType;
use pocketmine\world\BlockTransaction;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\block\utils\EggCrackState;
use pocketmine\block\utils\TurtleEggCount;
use pocketmine\data\runtime\RuntimeDataDescriber;

class TurtleEgg extends Transparent{
	protected EggCrackState $crackedState = EggCrackState::NO_CRACKS;
	protected TurtleEggCount $eggCount = TurtleEggCount::ONE_EGG;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->enum($this->crackedState);
		$w->enum($this->eggCount);
	}

	public function getCrackedState() : EggCrackState{ return $this->crackedState; }

	/** @return $this */
	public function setCrackedState(EggCrackState $crackedState) : self{
		$this->crackedState = $crackedState;
		return $this;
	}

	public function getEggCount() : TurtleEggCount{ return $this->eggCount; }

	/** @return $this */
	public function setEggCount(TurtleEggCount $eggCount) : self{
		$this->eggCount = $eggCount;
		return $this;
	}

	private function getEggAmount() : int{
		return match($this->eggCount){
			TurtleEggCount::ONE_EGG => 1,
			TurtleEggCount::TWO_EGG => 2,
			TurtleEggCount::THREE_EGG => 3,
			TurtleEggCount::FOUR_EGG => 4,
		};
	}

	public function canBePlacedAt(Block $blockReplace, Vector3 $clickVector, int $face, bool $isClickedBlock) : bool{
		if($blockReplace instanceof TurtleEgg){
			return $blockReplace->eggCount !== TurtleEggCount::FOUR_EGG;
		}
		return parent::canBePlacedAt($blockReplace, $clickVector, $face, $isClickedBlock);
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($blockReplace instanceof TurtleEgg){
			$this->crackedState = $blockReplace->crackedState;
			$this->eggCount = match($blockReplace->eggCount){
				TurtleEggCount::ONE_EGG => TurtleEggCount::TWO_EGG,
				TurtleEggCount::TWO_EGG => TurtleEggCount::THREE_EGG,
				default => TurtleEggCount::FOUR_EGG,
			};
		}
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return [];
	}

	public function isAffectedBySilkTouch() : bool{
		return true;
	}

	public function getSilkTouchDrops(Item $item) : array{
		return [$this->asItem()->setCount($this->getEggAmount())];
	}

	protected function recalculateCollisionBoxes() : array{
		return [AxisAlignedBB::one()->contract(3 / 16, 0, 3 / 16)->trim(Facing::UP, 9 / 16)];
	}

	public function getSupportType(int $facing) : SupportType{
		return SupportType::NONE;
	}

	public function onEntityLand(Entity $entity) : ?float{
		//jumping on eggs breaks one of them at a time
		if($entity instanceof Living && mt_rand(1, 3) === 1){
			$world = $this->position->getWorld();
			if($this->eggCount === TurtleEggCount::ONE_EGG){
				$world->setBlock($this->position, VanillaBlocks::AIR());
			}else{
				$this->eggCount = match($this->eggCount){
					TurtleEggCount::FOUR_EGG => TurtleEggCount::THREE_EGG,
					TurtleEggCount::THREE_EGG => TurtleEggCount::TWO_EGG,
					default => TurtleEggCount::ONE_EGG,
				};
				$world->setBlock($this->position, $this);
			}
		}
		return null;
	}
}
