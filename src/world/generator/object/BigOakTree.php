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

use pocketmine\block\VanillaBlocks;
use pocketmine\math\Axis;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use function abs;
use function max;
use function round;

/**
 * The large oak with long branches which oak saplings sometimes grow into.
 */
class BigOakTree extends ShapedTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::OAK_LOG(), VanillaBlocks::OAK_LEAVES());
	}

	protected function pickHeight(Random $random) : int{
		return 7 + $random->nextBoundedInt(6);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		$this->addTrunk($base, 0, $height - 1);
		$this->addCluster($base->add(0, $height - 2, 0), $random);

		$branches = 3 + $random->nextBoundedInt(4);
		for($i = 0; $i < $branches; ++$i){
			$startY = 3 + $random->nextBoundedInt(max(1, $height - 6));
			$dx = $random->nextBoundedInt(9) - 4;
			$dz = $random->nextBoundedInt(9) - 4;
			if(abs($dx) + abs($dz) < 2){
				$dx += $random->nextBoolean() ? 3 : -3;
			}
			$rise = 1 + $random->nextBoundedInt(2);

			$steps = max(abs($dx), abs($dz));
			$end = $base->add(0, $startY, 0);
			for($step = 1; $step <= $steps; ++$step){
				$progress = $step / $steps;
				$end = $base->add((int) round($dx * $progress), $startY + (int) round($rise * $progress), (int) round($dz * $progress));
				$this->addLog($end, abs($dx) >= abs($dz) ? Axis::X : Axis::Z);
			}
			$this->addCluster($end, $random);
		}
	}

	private function addCluster(Vector3 $center, Random $random) : void{
		$this->addLeaves($center, 2, $random);
		$this->addLeaves($center->add(0, 1, 0), 2, $random);
		$this->addLeaves($center->add(0, 2, 0), 1, $random);
		$this->addLeaves($center->add(0, -1, 0), 1, $random);
	}
}
