<?php

declare(strict_types=1);

namespace pocketmine\entity\object;

use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\inventory\ArmorInventory;
use pocketmine\item\Armor;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\MobArmorEquipmentPacket;
use pocketmine\network\mcpe\protocol\MobEquipmentPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\inventory\ContainerIds;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStack;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use pocketmine\player\Player;

use function abs;

class ArmorStand extends Entity{
	private const TAG_SLOT = "Slot";
	private const SLOT_HAND = 4;

	/** @var Item[] head, chest, legs, feet, hand */
	private array $equipment = [];

	public static function getNetworkTypeId() : string{ return EntityIds::ARMOR_STAND; }

	protected function getInitialSizeInfo() : EntitySizeInfo{ return new EntitySizeInfo(1.975, 0.5); }

	protected function getInitialDragMultiplier() : float{ return 0.02; }

	protected function getInitialGravity() : float{ return 0.04; }

	protected function initEntity(CompoundTag $nbt) : void{
		parent::initEntity($nbt);
		for($slot = 0; $slot <= self::SLOT_HAND; $slot++){
			$tag = $nbt->getCompoundTag(self::TAG_SLOT . $slot);
			$this->equipment[$slot] = $tag !== null ? Item::safeNbtDeserialize($tag, "ArmorStand slot $slot") : VanillaItems::AIR();
		}
	}

	public function saveNBT() : CompoundTag{
		$nbt = parent::saveNBT();
		foreach($this->equipment as $slot => $item){
			if(!$item->isNull()){
				$nbt->setTag(self::TAG_SLOT . $slot, $item->nbtSerialize());
			}
		}
		return $nbt;
	}

	public function getEquipment(int $slot) : Item{ return clone $this->equipment[$slot]; }

	public function setEquipment(int $slot, Item $item) : void{
		$this->equipment[$slot] = clone $item;
		NetworkBroadcastUtils::broadcastPackets($this->getViewers(), $this->equipmentPackets($this->getViewers()));
	}

	/**
	 * @param Player[] $viewers
	 * @return (MobArmorEquipmentPacket|MobEquipmentPacket)[]
	 */
	private function equipmentPackets(array $viewers) : array{
		$viewer = null;
		foreach($viewers as $viewer){
			break;
		}
		if($viewer === null){
			return [];
		}
		$converter = $viewer->getNetworkSession()->getTypeConverter();
		$wrap = fn(int $slot) => ItemStackWrapper::legacy($converter->coreItemStackToNet($this->equipment[$slot]));
		return [
			MobArmorEquipmentPacket::create($this->getId(), $wrap(0), $wrap(1), $wrap(2), $wrap(3), new ItemStackWrapper(0, ItemStack::null())),
			MobEquipmentPacket::create($this->getId(), $wrap(self::SLOT_HAND), 0, 0, ContainerIds::INVENTORY)
		];
	}

	protected function sendSpawnPacket(Player $player) : void{
		parent::sendSpawnPacket($player);
		foreach($this->equipmentPackets([$player]) as $packet){
			$player->getNetworkSession()->sendDataPacket($packet);
		}
	}

	public function onInteract(Player $player, Vector3 $clickPos) : bool{
		$inventory = $player->getInventory();
		$held = $inventory->getItemInHand();

		if($held->isNull()){
			$height = abs($clickPos->y) <= 3 ? $clickPos->y : $clickPos->y - $this->location->y;
			$preferred = match(true){
				$height >= 1.5 => ArmorInventory::SLOT_HEAD,
				$height >= 0.9 => ArmorInventory::SLOT_CHEST,
				$height >= 0.4 => ArmorInventory::SLOT_LEGS,
				default => ArmorInventory::SLOT_FEET
			};
			foreach([$preferred, self::SLOT_HAND, 0, 1, 2, 3] as $slot){
				if(!$this->equipment[$slot]->isNull()){
					$inventory->setItemInHand($this->getEquipment($slot));
					$this->setEquipment($slot, VanillaItems::AIR());
					return true;
				}
			}
			return false;
		}

		$slot = $held instanceof Armor ? $held->getArmorSlot() : self::SLOT_HAND;
		$old = $this->getEquipment($slot);
		$new = (clone $held)->setCount(1);
		if($held->getCount() > 1 && !$old->isNull()){
			if(!$inventory->canAddItem($old)){
				return false;
			}
			$held->pop();
			$inventory->setItemInHand($held);
			$inventory->addItem($old);
		}elseif($held->getCount() > 1){
			$held->pop();
			$inventory->setItemInHand($held);
		}else{
			$inventory->setItemInHand($old);
		}
		$this->setEquipment($slot, $new);
		return true;
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->call();
		if($source->isCancelled() || !$source instanceof EntityDamageByEntityEvent){
			return;
		}
		$damager = $source->getDamager();
		if($damager instanceof Player && !$this->isFlaggedForDespawn()){
			foreach($this->equipment as $item){
				if(!$item->isNull()){
					$this->getWorld()->dropItem($this->location, $item);
				}
			}
			if($damager->hasFiniteResources()){
				$this->getWorld()->dropItem($this->location, VanillaItems::ARMOR_STAND());
			}
			$this->flagForDespawn();
		}
	}

	public function getPickedItem() : ?Item{ return VanillaItems::ARMOR_STAND(); }
}
