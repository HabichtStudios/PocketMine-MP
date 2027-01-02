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

namespace pocketmine\entity\projectile;

use pocketmine\block\Water;
use pocketmine\entity\animation\FishHookAnimation;
use pocketmine\entity\Entity;
use pocketmine\entity\EntitySizeInfo;
use pocketmine\entity\Living;
use pocketmine\entity\Location;
use pocketmine\entity\object\ItemEntity;
use pocketmine\event\player\PlayerFishEvent;
use pocketmine\item\FishingLoot;
use pocketmine\item\VanillaItems;
use pocketmine\math\RayTraceResult;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\network\mcpe\protocol\types\ActorEvent;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\player\Player;
use pocketmine\world\particle\BubbleParticle;
use pocketmine\world\particle\SplashParticle;
use pocketmine\world\sound\FishSplashSound;
use function floor;
use function max;
use function min;
use function mt_rand;
use function sqrt;

class FishingHook extends Projectile{
	private const MAX_LINE_LENGTH = 32;

	private ?int $hookedEntityId = null;
	/** Ticks until the next bite */
	private int $waitTicks = 0;
	/** Ticks left to reel in the fish which is currently biting */
	private int $biteTicks = 0;

	public static function getNetworkTypeId() : string{ return EntityIds::FISHING_HOOK; }

	public function __construct(Location $location, ?Entity $shootingEntity, private int $lureLevel = 0, private int $luckLevel = 0, ?CompoundTag $nbt = null){
		parent::__construct($location, $shootingEntity, $nbt);
		$this->resetWaitTime();
	}

	protected function getInitialSizeInfo() : EntitySizeInfo{ return new EntitySizeInfo(0.25, 0.25); }

	protected function getInitialDragMultiplier() : float{ return 0.08; }

	protected function getInitialGravity() : float{ return 0.04; }

	public function canSaveWithChunk() : bool{ return false; }

	public function canCollideWith(Entity $entity) : bool{
		return $this->hookedEntityId === null && $entity->getId() !== $this->getOwningEntityId() && ($entity instanceof Living || $entity instanceof ItemEntity);
	}

	public function isBiting() : bool{
		return $this->biteTicks > 0;
	}

	private function resetWaitTime() : void{
		$this->waitTicks = max(20, mt_rand(100, 600) - $this->lureLevel * 100);
	}

	private function getHookedEntity() : ?Entity{
		return $this->hookedEntityId === null ? null : $this->getWorld()->getEntity($this->hookedEntityId);
	}

	private function getWaterBelow() : ?Water{
		$block = $this->getWorld()->getBlock($this->location);
		return $block instanceof Water ? $block : null;
	}

	protected function tryChangeMovement() : void{
		$water = $this->getWaterBelow();
		if($water === null){
			parent::tryChangeMovement();
			return;
		}
		//float just below the surface
		$above = $this->getWorld()->getBlock($this->location->add(0, 1, 0));
		$surface = floor($this->location->y) + ($above instanceof Water ? 1.5 : 0.75);
		$lift = max(-0.1, min(0.1, ($surface - $this->location->y) * 0.2));
		$this->motion = new Vector3($this->motion->x * 0.6, $this->motion->y * 0.4 + $lift, $this->motion->z * 0.6);
	}

	private function isLineBroken() : bool{
		$owner = $this->getOwningEntity();
		if(!$owner instanceof Player || !$owner->isAlive() || $owner->getWorld() !== $this->getWorld()){
			return true;
		}
		if($owner->getPosition()->distanceSquared($this->location) > self::MAX_LINE_LENGTH ** 2){
			return true;
		}
		$rod = VanillaItems::FISHING_ROD()->getTypeId();
		return $owner->getInventory()->getItemInHand()->getTypeId() !== $rod && $owner->getOffHandInventory()->getItem(0)->getTypeId() !== $rod;
	}

	protected function entityBaseTick(int $tickDiff = 1) : bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if($this->isFlaggedForDespawn()){
			return $hasUpdate;
		}
		if($this->isLineBroken()){
			$this->flagForDespawn();
			return true;
		}

		$hooked = $this->getHookedEntity();
		if($hooked !== null){
			if($hooked->isFlaggedForDespawn() || !$hooked->isAlive()){
				$this->hookedEntityId = null;
				$this->onGround = false;
			}else{
				$this->setPosition($hooked->getPosition()->add(0, $hooked->getSize()->getHeight() * 0.75, 0));
				$this->motion = Vector3::zero();
			}
		}elseif($this->getWaterBelow() !== null){
			$this->tickFishing($tickDiff);
		}

		return true;
	}

	private function tickFishing(int $tickDiff) : void{
		$world = $this->getWorld();
		if($this->biteTicks > 0){
			$this->biteTicks -= $tickDiff;
			if($this->biteTicks <= 0){
				$this->biteTicks = 0;
				$this->resetWaitTime();
			}
			return;
		}

		$step = $tickDiff;
		if($world->isRaining() && mt_rand(0, 3) === 0){
			$step += 1;
		}
		$x = $this->location->getFloorX();
		$z = $this->location->getFloorZ();
		if(($world->getHighestBlockAt($x, $z) ?? 0) > $this->location->getFloorY() + 1 && mt_rand(0, 1) === 0){
			$step = 0; //fish bite less often without a view of the sky
		}
		$this->waitTicks -= $step;

		if($this->waitTicks <= 0){
			$this->biteTicks = mt_rand(20, 40);
			$this->motion = new Vector3($this->motion->x, -0.25, $this->motion->z);
			$this->broadcastSound(new FishSplashSound());
			$this->broadcastAnimation(new FishHookAnimation($this, ActorEvent::FISH_HOOK_HOOK));
			for($i = 0; $i < 10; ++$i){
				$world->addParticle($this->location->add(mt_rand(-25, 25) / 100, 0.2, mt_rand(-25, 25) / 100), new SplashParticle());
			}
		}elseif($this->waitTicks < 40){
			//the fish approaches
			$distance = $this->waitTicks / 20;
			$world->addParticle($this->location->add($distance, 0, $distance * 0.5), new BubbleParticle());
		}
	}

	/**
	 * Pulls in the line and gives the catch to the owner.
	 *
	 * @return int durability lost by the fishing rod
	 */
	public function reelIn() : int{
		$owner = $this->getOwningEntity();
		$damage = 0;
		if($owner instanceof Player){
			$pull = $owner->getEyePos()->subtractVector($this->location);
			$motion = $pull->multiply(0.1)->add(0, sqrt($pull->length()) * 0.08, 0);

			$hooked = $this->getHookedEntity();
			if($hooked !== null){
				$hooked->setMotion($motion);
				$damage = $hooked instanceof ItemEntity ? 3 : 5;
			}elseif($this->isBiting()){
				$ev = new PlayerFishEvent($owner, FishingLoot::generate($this->luckLevel), mt_rand(1, 6));
				$ev->call();
				if(!$ev->isCancelled()){
					$world = $this->getWorld();
					$world->dropItem($this->location, $ev->getItem(), $motion, 0);
					if($ev->getXpAmount() > 0){
						$world->dropExperience($owner->getPosition(), $ev->getXpAmount());
					}
					$damage = 1;
				}
			}elseif($this->blockHit !== null){
				$damage = 2;
			}
		}
		$this->flagForDespawn();
		return $damage;
	}

	protected function onHitEntity(Entity $entityHit, RayTraceResult $hitResult) : void{
		$this->hookedEntityId = $entityHit->getId();
	}

	protected function onDispose() : void{
		$owner = $this->getOwningEntity();
		if($owner instanceof Player && $owner->getFishingHook() === $this){
			$owner->setFishingHook(null);
		}
		parent::onDispose();
	}
}
