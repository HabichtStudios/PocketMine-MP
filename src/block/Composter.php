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
use pocketmine\item\ItemBlock;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function mt_rand;
use pocketmine\data\runtime\RuntimeDataDescriber;

class Composter extends Transparent{
	protected int $fillLevel = 0;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->boundedIntAuto(0, 8, $this->fillLevel);
	}

	public function getFillLevel() : int{ return $this->fillLevel; }

	/** @return $this */
	public function setFillLevel(int $fillLevel) : self{
		if($fillLevel < 0 || $fillLevel > 8){
			throw new \InvalidArgumentException("FillLevel must be in range 0 ... 8");
		}
		$this->fillLevel = $fillLevel;
		return $this;
	}

	public function getFlameEncouragement() : int{
		return 5;
	}

	public function getFlammability() : int{
		return 20;
	}

	private const READY_DELAY_TICKS = 20;

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		$world = $this->position->getWorld();
		if($this->fillLevel >= 7){
			if($this->fillLevel === 8){
				$world->dropItem($this->position->add(0.5, 1, 0.5), VanillaItems::BONE_MEAL());
				$world->setBlock($this->position, $this->setFillLevel(0));
			}else{
				//the update might have been lost, e.g. due to a server restart
				$world->scheduleDelayedBlockUpdate($this->position, self::READY_DELAY_TICKS);
			}
			return true;
		}

		$chance = self::getCompostChance($item);
		if($chance === 0){
			return false;
		}
		$item->pop();
		//the first item always adds a layer
		if($this->fillLevel === 0 || mt_rand(1, 100) <= $chance){
			$world->setBlock($this->position, $this->setFillLevel($this->fillLevel + 1));
			if($this->fillLevel === 7){
				$world->scheduleDelayedBlockUpdate($this->position, self::READY_DELAY_TICKS);
			}
		}
		return true;
	}

	public function onScheduledUpdate() : void{
		if($this->fillLevel === 7){
			$this->position->getWorld()->setBlock($this->position, $this->setFillLevel(8));
		}
	}

	/**
	 * Returns the percentage chance of the item adding a compost layer, or 0 if it can't be composted.
	 */
	public static function getCompostChance(Item $item) : int{
		if($item instanceof ItemBlock){
			$block = $item->getBlock();
			if($block instanceof Leaves && $block->getTypeId() !== BlockTypeIds::AZALEA_LEAVES && $block->getTypeId() !== BlockTypeIds::FLOWERING_AZALEA_LEAVES){
				return 30;
			}
			if($block instanceof Sapling){
				return 30;
			}
			if($block instanceof Flower){
				return 65;
			}
		}

		$chance = match($item->getTypeId()){
			ItemTypeIds::WHEAT_SEEDS, ItemTypeIds::PUMPKIN_SEEDS, ItemTypeIds::MELON_SEEDS, ItemTypeIds::BEETROOT_SEEDS, ItemTypeIds::TORCHFLOWER_SEEDS, ItemTypeIds::DRIED_KELP, ItemTypeIds::SWEET_BERRIES, ItemTypeIds::GLOW_BERRIES => 30,
			ItemTypeIds::MELON => 50,
			ItemTypeIds::APPLE, ItemTypeIds::BEETROOT, ItemTypeIds::CARROT, ItemTypeIds::COCOA_BEANS, ItemTypeIds::POTATO, ItemTypeIds::WHEAT => 65,
			ItemTypeIds::BREAD, ItemTypeIds::BAKED_POTATO, ItemTypeIds::COOKIE, ItemTypeIds::PITCHER_POD => 85,
			ItemTypeIds::PUMPKIN_PIE => 100,
			default => 0
		};
		if($chance !== 0 || !$item instanceof ItemBlock){
			return $chance;
		}

		return match($item->getBlock()->getTypeId()){
			BlockTypeIds::TALL_GRASS, BlockTypeIds::KELP, BlockTypeIds::SEAGRASS, BlockTypeIds::MOSS_CARPET, BlockTypeIds::HANGING_ROOTS, BlockTypeIds::MANGROVE_ROOTS, BlockTypeIds::SMALL_DRIPLEAF, BlockTypeIds::PINK_PETALS, BlockTypeIds::LEAF_LITTER, BlockTypeIds::WILDFLOWERS, BlockTypeIds::PALE_MOSS_CARPET, BlockTypeIds::PALE_HANGING_MOSS, BlockTypeIds::SHORT_DRY_GRASS, BlockTypeIds::BUSH, BlockTypeIds::FIREFLY_BUSH, BlockTypeIds::CHERRY_SAPLING, BlockTypeIds::PALE_OAK_SAPLING, BlockTypeIds::POPLAR_SAPLING => 30,
			BlockTypeIds::CACTUS, BlockTypeIds::SUGARCANE, BlockTypeIds::VINES, BlockTypeIds::WEEPING_VINES, BlockTypeIds::TWISTING_VINES, BlockTypeIds::DOUBLE_TALLGRASS, BlockTypeIds::GLOW_LICHEN, BlockTypeIds::AZALEA_LEAVES, BlockTypeIds::FLOWERING_AZALEA_LEAVES, BlockTypeIds::TALL_DRY_GRASS, BlockTypeIds::NETHER_SPROUTS => 50,
			BlockTypeIds::FERN, BlockTypeIds::LARGE_FERN, BlockTypeIds::BROWN_MUSHROOM, BlockTypeIds::RED_MUSHROOM, BlockTypeIds::LILY_PAD, BlockTypeIds::MELON, BlockTypeIds::PUMPKIN, BlockTypeIds::CARVED_PUMPKIN, BlockTypeIds::SEA_PICKLE, BlockTypeIds::CRIMSON_FUNGUS, BlockTypeIds::WARPED_FUNGUS, BlockTypeIds::CRIMSON_ROOTS, BlockTypeIds::WARPED_ROOTS, BlockTypeIds::SHROOMLIGHT, BlockTypeIds::SPORE_BLOSSOM, BlockTypeIds::AZALEA, BlockTypeIds::MOSS_BLOCK, BlockTypeIds::PALE_MOSS_BLOCK, BlockTypeIds::BIG_DRIPLEAF_HEAD, BlockTypeIds::NETHER_WART, BlockTypeIds::OPEN_EYEBLOSSOM, BlockTypeIds::CLOSED_EYEBLOSSOM, BlockTypeIds::GOLDEN_DANDELION => 65,
			BlockTypeIds::HAY_BALE, BlockTypeIds::BROWN_MUSHROOM_BLOCK, BlockTypeIds::RED_MUSHROOM_BLOCK, BlockTypeIds::MUSHROOM_STEM, BlockTypeIds::NETHER_WART_BLOCK, BlockTypeIds::WARPED_WART_BLOCK, BlockTypeIds::FLOWERING_AZALEA, BlockTypeIds::PITCHER_PLANT, BlockTypeIds::TORCHFLOWER => 85,
			BlockTypeIds::CAKE => 100,
			default => 0
		};
	}

	public function getFuelTime() : int{
		return 300;
	}
}
