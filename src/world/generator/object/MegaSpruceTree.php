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

namespace pocketmine\world\generator\object;

use pocketmine\block\BlockTypeIds;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;
use function floor;
use function min;

class MegaSpruceTree extends ShapedTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::SPRUCE_LOG(), VanillaBlocks::SPRUCE_LEAVES(), 2);
	}

	protected function pickHeight(Random $random) : int{
		return 13 + $random->nextRange(0, 2) + $random->nextRange(0, 14);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		$this->addTrunk($base, 0, $height);

		//either only a small tip (like in old growth pine taigas) or a crown reaching far down
		$crownHeight = $random->nextBoolean() ? $random->nextRange(3, 7) : $random->nextRange(13, 17);
		$crownHeight = min($crownHeight, $height - 2);
		$previous = 0;
		for($depth = $crownHeight; $depth >= 0; --$depth){
			$y = $height - $depth;
			$radius = (int) floor(($depth / $crownHeight) * 3.5);
			//every other layer is pulled in, which gives spruces their jagged outline
			if($depth > 0 && $radius === $previous && $y % 2 === 0){
				$this->addLeaves($base->add(0, $y, 0), $radius + 1, $random, 2);
			}else{
				$this->addLeaves($base->add(0, $y, 0), $radius, $random, 2);
			}
			$previous = $radius;
		}
		$this->addLeaves($base->add(0, $height + 1, 0), 0, $random, 2);
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		$this->placeDirt($base, $transaction);

		//the ground around the tree turns into podzol
		for($x = -3; $x <= 4; ++$x){
			for($z = -3; $z <= 4; ++$z){
				if(($x - 0.5) ** 2 + ($z - 0.5) ** 2 > 14 || $random->nextBoundedInt(4) === 0){
					continue;
				}
				for($y = 0; $y >= -2; --$y){
					[$bx, $by, $bz] = [$base->getFloorX() + $x, $base->getFloorY() - 1 + $y, $base->getFloorZ() + $z];
					$type = $transaction->fetchBlockAt($bx, $by, $bz)->getTypeId();
					if($type === BlockTypeIds::GRASS || $type === BlockTypeIds::DIRT){
						$transaction->addBlockAt($bx, $by, $bz, VanillaBlocks::PODZOL());
						break;
					}
				}
			}
		}
	}
}
