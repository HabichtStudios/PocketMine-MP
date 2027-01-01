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
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function abs;
use function mt_rand;

class MossBlock extends Opaque{
	private const SPREAD_RADIUS = 3;

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if(!$item instanceof Fertilizer || $this->getSide(Facing::UP)->getTypeId() !== BlockTypeIds::AIR){
			return false;
		}
		$item->pop();

		$world = $this->position->getWorld();
		for($x = -self::SPREAD_RADIUS; $x <= self::SPREAD_RADIUS; ++$x){
			for($z = -self::SPREAD_RADIUS; $z <= self::SPREAD_RADIUS; ++$z){
				//leave the corners out so the patch looks less square
				if(abs($x) === self::SPREAD_RADIUS && abs($z) === self::SPREAD_RADIUS){
					continue;
				}
				foreach([0, 1, -1] as $y){
					$pos = $this->position->add($x, $y, $z);
					if(!$world->isInWorld($pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ())){
						continue;
					}
					$block = $world->getBlock($pos);
					$above = $block->getSide(Facing::UP);
					if($above->getTypeId() !== BlockTypeIds::AIR){
						continue;
					}
					if($this->canSpreadTo($block)){
						if(!BlockEventHelper::spread($block, clone $this, $this)){
							continue;
						}
					}elseif(!$block->hasSameTypeId($this)){
						continue;
					}
					$this->growVegetation($above);
					break;
				}
			}
		}
		return true;
	}

	private function canSpreadTo(Block $block) : bool{
		return match($block->getTypeId()){
			BlockTypeIds::STONE, BlockTypeIds::ANDESITE, BlockTypeIds::DIORITE, BlockTypeIds::GRANITE,
			BlockTypeIds::DEEPSLATE, BlockTypeIds::TUFF, BlockTypeIds::DIRT, BlockTypeIds::GRASS => true,
			default => false
		};
	}

	private function growVegetation(Block $air) : void{
		if($this->getTypeId() !== BlockTypeIds::MOSS_BLOCK){
			return;
		}
		$roll = mt_rand(1, 100);
		$plant = match(true){
			$roll <= 15 => VanillaBlocks::TALL_GRASS(),
			$roll <= 25 => VanillaBlocks::MOSS_CARPET(),
			$roll <= 29 => VanillaBlocks::AZALEA(),
			$roll <= 31 => VanillaBlocks::FLOWERING_AZALEA(),
			default => null
		};
		if($plant !== null){
			BlockEventHelper::spread($air, $plant, $this);
		}
	}
}
