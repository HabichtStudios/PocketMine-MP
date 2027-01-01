<?php

declare(strict_types=1);

namespace pocketmine\block\tile;

use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

class BrushableBlock extends Spawnable{
	private const TAG_ITEM = "item";

	private ?Item $item = null;
	private int $lastBrushTick = 0;

	public function __construct(World $world, Vector3 $pos){
		parent::__construct($world, $pos);
	}

	/** Item revealed by brushing, or null to pick random loot. */
	public function getItem() : ?Item{ return $this->item === null ? null : clone $this->item; }

	public function setItem(?Item $item) : void{
		$this->item = $item === null || $item->isNull() ? null : clone $item;
	}

	public function getLastBrushTick() : int{ return $this->lastBrushTick; }

	public function setLastBrushTick(int $tick) : void{ $this->lastBrushTick = $tick; }

	public function readSaveData(CompoundTag $nbt) : void{
		if(($tag = $nbt->getCompoundTag(self::TAG_ITEM)) !== null){
			$item = Item::safeNbtDeserialize($tag, "BrushableBlock ($this->position)");
			$this->item = $item->equals(VanillaItems::AIR()) ? null : $item;
		}
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		if($this->item !== null){
			$nbt->setTag(self::TAG_ITEM, $this->item->nbtSerialize());
		}
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		//NOOP - the client only needs the block state
	}
}
