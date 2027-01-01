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

use pocketmine\block\Leaves;
use pocketmine\block\VanillaBlocks;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

class PoplarTree extends ShapedTree{

	public function __construct(Leaves $leaves){
		parent::__construct(VanillaBlocks::POPLAR_LOG(), $leaves);
	}

	protected function pickHeight(Random $random) : int{
		return $random->nextRange(7, 11);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		$this->addTrunk($base, 0, $height);
		//tall and narrow crown, starting at a random height
		$start = $random->nextRange(2, 3);
		for($y = $start; $y <= $height; ++$y){
			$radius = match(true){
				$y >= $height - 1 => 1,
				$y === $start => 1,
				default => $random->nextRange(1, 2)
			};
			$this->addLeaves($base->add(0, $y, 0), $radius, $random);
		}
		$this->addLeaves($base->add(0, $height + 1, 0), 0, $random);
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		$this->placeDirt($base, $transaction);
	}
}
