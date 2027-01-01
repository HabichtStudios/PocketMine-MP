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

namespace pocketmine\block\tile;

use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\network\mcpe\convert\TypeConverter;
use pocketmine\world\World;

class DecoratedPot extends Spawnable{
	private const TAG_ITEM = "item"; //TAG_Compound
	private const TAG_SHERDS = "sherds"; //TAG_List<TAG_String>

	private Item $item;
	private ?ListTag $sherds = null;

	public function __construct(World $world, Vector3 $pos){
		$this->item = VanillaItems::AIR();
		parent::__construct($world, $pos);
	}

	public function getItem() : Item{
		return clone $this->item;
	}

	public function setItem(Item $item) : void{
		$this->item = clone $item;
	}

	public function readSaveData(CompoundTag $nbt) : void{
		if(($itemTag = $nbt->getCompoundTag(self::TAG_ITEM)) !== null){
			$this->item = Item::safeNbtDeserialize($itemTag, "DecoratedPot ($this->position)");
		}
		$sherds = $nbt->getTag(self::TAG_SHERDS);
		if($sherds instanceof ListTag && $sherds->getTagType() === NBT::TAG_String){
			$this->sherds = clone $sherds;
		}
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		if(!$this->item->isNull()){
			$nbt->setTag(self::TAG_ITEM, $this->item->nbtSerialize());
		}
		$this->writeSherds($nbt);
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		if(!$this->item->isNull()){
			$nbt->setTag(self::TAG_ITEM, TypeConverter::getInstance()->getItemTranslator()->toNetworkNbt($this->item));
		}
		$this->writeSherds($nbt);
	}

	/**
	 * Writes the decorations of the pot, if it has any.
	 */
	public function writeSherds(CompoundTag $nbt) : void{
		if($this->sherds !== null){
			$nbt->setTag(self::TAG_SHERDS, clone $this->sherds);
		}
	}

	protected function onBlockDestroyedHook() : void{
		if(!$this->item->isNull()){
			$this->position->getWorld()->dropItem($this->position->add(0.5, 0.5, 0.5), $this->item);
			$this->item = VanillaItems::AIR();
		}
	}
}
