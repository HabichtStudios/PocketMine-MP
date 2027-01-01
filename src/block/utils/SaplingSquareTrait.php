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

namespace pocketmine\block\utils;

use pocketmine\math\Vector3;
use pocketmine\world\Position;

/**
 * For saplings which grow big trees when four of them are planted in a square.
 */
trait SaplingSquareTrait{

	abstract protected function getPosition() : Position;

	/**
	 * Returns the north-west corner of the 2x2 square of saplings this sapling is part of, or null if there is none.
	 */
	private function findSquare() : ?Vector3{
		$position = $this->getPosition();
		$world = $position->getWorld();
		foreach([0, -1] as $dx){
			foreach([0, -1] as $dz){
				$corner = $position->add($dx, 0, $dz);
				foreach([[0, 0], [1, 0], [0, 1], [1, 1]] as [$x, $z]){
					if(!$world->getBlock($corner->add($x, 0, $z))->hasSameTypeId($this)){
						continue 2;
					}
				}
				return $corner;
			}
		}
		return null;
	}
}
