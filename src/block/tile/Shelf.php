<?php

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

class Shelf extends Spawnable{
	private const TAG_ITEMS = "Items";
	private const SIZE = 3;

	/** @var Item[] */
	private array $items = [];

	public function __construct(World $world, Vector3 $pos){
		for($i = 0; $i < self::SIZE; $i++){
			$this->items[$i] = VanillaItems::AIR();
		}
		parent::__construct($world, $pos);
	}

	public function getItem(int $slot) : Item{
		return clone $this->items[$slot];
	}

	public function setItem(int $slot, Item $item) : void{
		$this->items[$slot] = clone $item;
		$this->clearSpawnCompoundCache();
	}

	public function readSaveData(CompoundTag $nbt) : void{
		$list = $nbt->getListTag(self::TAG_ITEMS, CompoundTag::class);
		if($list !== null){
			foreach($list as $i => $tag){
				if($i < self::SIZE && $tag->getString("Name", "") !== ""){
					$this->items[$i] = Item::safeNbtDeserialize($tag, "Shelf ($this->position) slot $i");
				}
			}
		}
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$list = new ListTag([], NBT::TAG_Compound);
		foreach($this->items as $item){
			$list->push($item->isNull() ? CompoundTag::create() : $item->nbtSerialize());
		}
		$nbt->setTag(self::TAG_ITEMS, $list);
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		$translator = TypeConverter::getInstance()->getItemTranslator();
		$list = new ListTag([], NBT::TAG_Compound);
		foreach($this->items as $item){
			$list->push($item->isNull() ? CompoundTag::create() : $translator->toNetworkNbt($item));
		}
		$nbt->setTag(self::TAG_ITEMS, $list);
	}

	protected function onBlockDestroyedHook() : void{
		foreach($this->items as $item){
			if(!$item->isNull()){
				$this->position->getWorld()->dropItem($this->position->add(0.5, 0.5, 0.5), $item);
			}
		}
	}
}
