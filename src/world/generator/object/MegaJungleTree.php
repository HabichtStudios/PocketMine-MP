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
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

class MegaJungleTree extends ShapedTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::JUNGLE_LOG(), VanillaBlocks::JUNGLE_LEAVES(), 2);
	}

	protected function pickHeight(Random $random) : int{
		return 10 + $random->nextRange(0, 2) + $random->nextRange(0, 19);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		$this->addTrunk($base, 0, $height);

		$this->addLeaves($base->add(0, $height - 1, 0), 4, $random, 2);
		$this->addLeaves($base->add(0, $height, 0), 3, $random, 2);
		$this->addLeaves($base->add(0, $height + 1, 0), 2, $random, 2);

		//side branches with their own small crowns
		for($y = $height - 2 - $random->nextRange(0, 3); $y > $height / 2; $y -= 2 + $random->nextRange(0, 3)){
			$facing = $this->randomFacing($random);
			//start on the side of the 2x2 trunk which the branch grows away from
			$start = $base->add($facing === Facing::EAST ? 1 : $random->nextRange(0, 1), $y, $facing === Facing::SOUTH ? 1 : $random->nextRange(0, 1));
			if($facing === Facing::WEST){
				$start = $base->add(0, $y, $random->nextRange(0, 1));
			}elseif($facing === Facing::NORTH){
				$start = $base->add($random->nextRange(0, 1), $y, 0);
			}
			$end = $this->addBranch($start, $facing, $random->nextRange(2, 4), 1);
			$this->addLeaves($end, 2, $random);
			$this->addLeaves($end->up(), 1, $random);
		}
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		$this->placeDirt($base, $transaction);

		//vines on the sides of the trunk
		for($y = 0; $y < $height; ++$y){
			for($x = 0; $x < 2; ++$x){
				for($z = 0; $z < 2; ++$z){
					foreach(Facing::HORIZONTAL as $side){
						$pos = $base->add($x, $y, $z)->getSide($side);
						[$vx, $vy, $vz] = [$pos->getFloorX(), $pos->getFloorY(), $pos->getFloorZ()];
						if($random->nextBoundedInt(4) === 0 && $transaction->fetchBlockAt($vx, $vy, $vz)->getTypeId() === BlockTypeIds::AIR){
							$transaction->addBlockAt($vx, $vy, $vz, VanillaBlocks::VINES()->setFace(Facing::opposite($side), true));
						}
					}
				}
			}
		}
	}
}
