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

namespace pocketmine\item;

use pocketmine\world\sound\ThrowSound;
use pocketmine\player\Player;
use pocketmine\math\Vector3;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\event\entity\ProjectileLaunchEvent;
use pocketmine\entity\projectile\FishingHook;
use pocketmine\entity\Location;
class FishingRod extends Durable{

	public function getMaxStackSize() : int{
		return 1;
	}

	public function getMaxDurability() : int{
		return 384;
	}

	public function onClickAir(Player $player, Vector3 $directionVector, array &$returnedItems) : ItemUseResult{
		$hook = $player->getFishingHook();
		if($hook !== null && !$hook->isFlaggedForDespawn() && !$hook->isClosed()){
			$damage = $hook->reelIn();
			$player->setFishingHook(null);
			if($damage > 0 && $player->hasFiniteResources()){
				$this->applyDamage($damage);
			}
			return ItemUseResult::SUCCESS;
		}

		$location = $player->getLocation();
		$hook = new FishingHook(
			Location::fromObject($player->getEyePos(), $player->getWorld(), $location->yaw, $location->pitch),
			$player,
			$this->getEnchantmentLevel(VanillaEnchantments::LURE()),
			$this->getEnchantmentLevel(VanillaEnchantments::LUCK_OF_THE_SEA())
		);
		$hook->setMotion($directionVector->multiply(1.1));

		$ev = new ProjectileLaunchEvent($hook);
		$ev->call();
		if($ev->isCancelled()){
			$hook->flagForDespawn();
			return ItemUseResult::FAIL;
		}
		$hook->spawnToAll();
		$player->setFishingHook($hook);
		$location->getWorld()->addSound($location, new ThrowSound());

		return ItemUseResult::SUCCESS;
	}
}
