<?php

declare(strict_types=1);

namespace pocketmine\entity\object;

use pocketmine\block\utils\DyeColor;
use pocketmine\data\bedrock\DyeColorIdMap;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Location;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\SetActorLinkPacket;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityLink;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataCollection;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataProperties;
use pocketmine\player\Player;

use function strtolower;

/** A placeable, dyed seat. */
class Cushion extends Entity{
	private const TAG_COLOR = "Color";

	private ?Player $rider = null;

	public static function getNetworkTypeId() : string{ return EntityIds::CUSHION; }

	public function __construct(Location $location, private DyeColor $color = DyeColor::WHITE, ?CompoundTag $nbt = null){
		parent::__construct($location, $nbt);
	}

	protected function getInitialSizeInfo() : EntitySizeInfo{ return new EntitySizeInfo(0.25, 0.875); }

	protected function getInitialDragMultiplier() : float{ return 0.0; }

	protected function getInitialGravity() : float{ return 0.0; }

	public function getColor() : DyeColor{ return $this->color; }

	public function getRider() : ?Player{ return $this->rider; }

	public function saveNBT() : CompoundTag{
		$nbt = parent::saveNBT();
		$nbt->setByte(self::TAG_COLOR, DyeColorIdMap::getInstance()->toId($this->color));
		return $nbt;
	}

	public function onInteract(Player $player, Vector3 $clickPos) : bool{
		if($this->rider !== null || $player->isSneaking()){
			return false;
		}
		$this->rider = $player;
		$properties = $player->getNetworkProperties();
		$properties->setGenericFlag(EntityMetadataFlags::RIDING, true);
		$properties->setVector3(EntityMetadataProperties::RIDER_SEAT_POSITION, new Vector3(0, 1.4, 0));
		$player->sendData(null);
		$this->broadcastLink($player, EntityLink::TYPE_RIDER);
		$player->teleport($this->location->add(0, 0.25, 0));
		$this->scheduleUpdate();
		return true;
	}

	public function dismount() : void{
		$rider = $this->rider;
		if($rider === null){
			return;
		}
		$this->rider = null;
		if(!$rider->isConnected() || $rider->isClosed()){
			return;
		}
		$rider->getNetworkProperties()->setGenericFlag(EntityMetadataFlags::RIDING, false);
		$rider->sendData(null);
		$this->broadcastLink($rider, EntityLink::TYPE_REMOVE);
	}

	private function broadcastLink(Player $rider, int $type) : void{
		$recipients = $this->getViewers();
		$recipients[] = $rider;
		NetworkBroadcastUtils::broadcastPackets($recipients, [
			SetActorLinkPacket::create(new EntityLink($this->getId(), $rider->getId(), $type, true, true, 0.0))
		]);
	}

	protected function entityBaseTick(int $tickDiff = 1) : bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		$rider = $this->rider;
		if($rider !== null){
			if(
				!$rider->isConnected() || !$rider->isAlive() || $rider->isSneaking() ||
				$rider->getWorld() !== $this->getWorld() || $rider->getPosition()->distanceSquared($this->location) > 4
			){
				$this->dismount();
			}
			return true;
		}
		return $hasUpdate;
	}

	public function attack(EntityDamageEvent $source) : void{
		$source->call();
		if($source->isCancelled() || !$source instanceof EntityDamageByEntityEvent){
			return;
		}
		$damager = $source->getDamager();
		if($damager instanceof Player && !$this->isFlaggedForDespawn()){
			if($damager->hasFiniteResources() && ($item = $this->asItem()) !== null){
				$this->getWorld()->dropItem($this->location, $item);
			}
			$this->dismount();
			$this->flagForDespawn();
		}
	}

	private function asItem() : ?Item{
		return StringToItemParser::getInstance()->parse(strtolower($this->color->name) . "_cushion");
	}

	public function getPickedItem() : ?Item{ return $this->asItem(); }

	protected function onDispose() : void{
		$this->dismount();
		parent::onDispose();
	}

	protected function syncNetworkData(EntityMetadataCollection $properties) : void{
		parent::syncNetworkData($properties);
		$properties->setByte(EntityMetadataProperties::COLOR, DyeColorIdMap::getInstance()->toId($this->color));
	}
}
