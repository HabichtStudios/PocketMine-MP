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

use pocketmine\entity\Entity;
use pocketmine\entity\Living;
use pocketmine\math\AxisAlignedBB;
use pocketmine\math\Facing;
use pocketmine\block\utils\SupportType;

class HoneyBlock extends Transparent{

	protected function recalculateCollisionBoxes() : array{
		return [AxisAlignedBB::one()->contract(1 / 16, 0, 1 / 16)->trim(Facing::UP, 1 / 16)];
	}

	public function getSupportType(int $facing) : SupportType{
		return SupportType::FULL;
	}

	public function onEntityLand(Entity $entity) : ?float{
		//honey absorbs 80% of fall damage; the first 3 blocks never do damage anyway
		if($entity instanceof Living && $entity->getFallDistance() > 3){
			$entity->setFallDistance(3 + ($entity->getFallDistance() - 3) * 0.2);
		}
		return null;
	}

	public function getFrictionFactor() : float{
		return 0.8;
	}

	public function hasEntityCollision() : bool{
		return true;
	}

	public function onEntityInside(Entity $entity) : bool{
		//sliding down the side of a honey block doesn't cause fall damage
		$entity->resetFallDistance();
		return true;
	}
}
