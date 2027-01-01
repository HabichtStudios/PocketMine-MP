<?php

declare(strict_types=1);

namespace pocketmine\block\tile;

use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\world\World;

use function array_shift;
use function count;

class Vault extends Spawnable{
	private const TAG_REWARDED = "rewarded_players";
	private const TAG_PENDING = "items_to_eject";

	/** @var true[] player UUID => true */
	private array $rewarded = [];
	/** @var Item[] */
	private array $pending = [];

	public function __construct(World $world, Vector3 $pos){
		parent::__construct($world, $pos);
		$world->scheduleDelayedBlockUpdate($this->position, 20);
	}

	public function hasRewarded(string $uuid) : bool{ return isset($this->rewarded[$uuid]); }

	/** @param Item[] $loot */
	public function reward(string $uuid, array $loot) : void{
		$this->rewarded[$uuid] = true;
		$this->pending = $loot;
	}

	public function hasPendingItems() : bool{ return count($this->pending) > 0; }

	public function takeNextItem() : ?Item{ return array_shift($this->pending); }

	public function readSaveData(CompoundTag $nbt) : void{
		foreach($nbt->getListTag(self::TAG_REWARDED, StringTag::class) ?? [] as $tag){
			$this->rewarded[$tag->getValue()] = true;
		}
		foreach($nbt->getListTag(self::TAG_PENDING, CompoundTag::class) ?? [] as $tag){
			$this->pending[] = Item::safeNbtDeserialize($tag, "Vault ($this->position) loot");
		}
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$rewarded = new ListTag([], NBT::TAG_String);
		foreach($this->rewarded as $uuid => $_){
			$rewarded->push(new StringTag((string) $uuid));
		}
		$nbt->setTag(self::TAG_REWARDED, $rewarded);

		$pending = new ListTag([], NBT::TAG_Compound);
		foreach($this->pending as $item){
			$pending->push($item->nbtSerialize());
		}
		$nbt->setTag(self::TAG_PENDING, $pending);
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		//NOOP
	}

	protected function onBlockDestroyedHook() : void{
		foreach($this->pending as $item){
			$this->position->getWorld()->dropItem($this->position->add(0.5, 0.5, 0.5), $item);
		}
		$this->pending = [];
	}
}
