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

use function shuffle;
use pocketmine\block\utils\BlockEventHelper;
use pocketmine\item\Fertilizer;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\Item;
use pocketmine\block\utils\StaticSupportTrait;
use pocketmine\math\Facing;

class DecorativePlant extends Flowable{

	public function getFlameEncouragement() : int{
		return 60;
	}

	public function getFlammability() : int{
		return 100;
	}

	use StaticSupportTrait;

	private function canBeSupportedAt(Block $block) : bool{
		$below = $block->getSide(Facing::DOWN);
		$onSoil = $below->hasTypeTag(BlockTypeTags::DIRT) || $below->hasTypeTag(BlockTypeTags::MUD);
		return match($this->getTypeId()){
			//dry vegetation also grows on sand and terracotta
			BlockTypeIds::SHORT_DRY_GRASS, BlockTypeIds::TALL_DRY_GRASS, BlockTypeIds::RED_SHRUB => $onSoil ||
				$below->hasTypeTag(BlockTypeTags::SAND) ||
				$below->getTypeId() === BlockTypeIds::HARDENED_CLAY ||
				$below->getTypeId() === BlockTypeIds::STAINED_CLAY,
			default => $onSoil
		};
	}

	public function getLightLevel() : int{
		return $this->getTypeId() === BlockTypeIds::FIREFLY_BUSH ? 2 : 0;
	}

	public function getDrops(Item $item) : array{
		if(($item->getBlockToolType() & BlockToolType::SHEARS) !== 0){
			return $this->getDropsForCompatibleTool($item);
		}
		return match($this->getTypeId()){
			BlockTypeIds::SHORT_DRY_GRASS, BlockTypeIds::TALL_DRY_GRASS, BlockTypeIds::BUSH => [],
			default => parent::getDrops($item)
		};
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($item instanceof Fertilizer && ($this->getTypeId() === BlockTypeIds::BUSH || $this->getTypeId() === BlockTypeIds::FIREFLY_BUSH)){
			if($this->spreadToNeighbour()){
				$item->pop();
			}
			return true;
		}
		if(!$item instanceof Fertilizer || $this->getTypeId() !== BlockTypeIds::SHORT_DRY_GRASS){
			return false;
		}
		if(BlockEventHelper::grow($this, VanillaBlocks::TALL_DRY_GRASS(), $player)){
			$item->pop();
		}
		return true;
	}

	private function spreadToNeighbour() : bool{
		$sides = Facing::HORIZONTAL;
		shuffle($sides);
		foreach($sides as $side){
			$target = $this->getSide($side);
			if($target->getTypeId() === BlockTypeIds::AIR && $this->canBeSupportedAt($target)){
				return BlockEventHelper::spread($target, clone $this, $this);
			}
		}
		return false;
	}
}
