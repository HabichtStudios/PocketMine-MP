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

use pocketmine\block\Block;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

/**
 * Thick trees with a bent trunk and a wide, flat crown, like dark oak and pale oak.
 */
abstract class CanopyOakTree extends ShapedTree{

	public function __construct(Block $trunkBlock, Block $leafBlock){
		parent::__construct($trunkBlock, $leafBlock, 2);
	}

	protected function pickHeight(Random $random) : int{
		return $random->nextRange(6, 8) + $random->nextRange(0, 1);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		//the upper part of the trunk bends to one side
		$facing = $this->randomFacing($random);
		$bendHeight = $height - $random->nextRange(1, 3);
		$bend = $random->nextRange(0, 2);
		$this->addTrunk($base, 0, $bendHeight);
		$top = $base;
		for($y = $bendHeight; $y < $height; ++$y){
			if($bend > 0){
				$top = $top->getSide($facing);
				--$bend;
				$this->addTrunk($top, $y - 1, $y);
			}
			$this->addTrunk($top, $y, $y + 1);
		}

		$crown = $top->add(0, $height, 0);
		$this->addLeaves($crown->add(0, -2, 0), 3, $random, 2);
		$this->addLeaves($crown->add(0, -1, 0), 3, $random, 2);
		$this->addLeaves($crown, 2, $random, 2);
		if($random->nextBoolean()){
			$this->addLeaves($crown->add(0, 1, 0), 0, $random, 2);
		}

		//short stubs around the trunk carry extra clumps of leaves
		for($x = -1; $x <= 2; ++$x){
			for($z = -1; $z <= 2; ++$z){
				$outside = $x === -1 || $x === 2 || $z === -1 || $z === 2;
				if(!$outside || $random->nextBoundedInt(5) !== 0){
					continue;
				}
				$length = $random->nextRange(2, 4);
				for($i = 2; $i < 2 + $length; ++$i){
					$this->addLog($top->add($x, $height - $i, $z));
				}
				$this->addLeaves($top->add($x, $height - 2, $z), 2, $random);
				$this->addLeaves($top->add($x, $height - 1, $z), 1, $random);
			}
		}
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		$this->placeDirt($base, $transaction);
	}
}
