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
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

class CherryTree extends ShapedTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::CHERRY_LOG(), VanillaBlocks::CHERRY_LEAVES());
	}

	protected function pickHeight(Random $random) : int{
		return $random->nextRange(6, 8);
	}

	protected function shape(Vector3 $base, int $height, Random $random) : void{
		//one to three crowns: either side branches, the trunk itself, or both
		$crowns = $random->nextRange(1, 3);
		$middle = $crowns !== 2;
		$trunkHeight = $middle ? $height : $height - 3;
		$this->addTrunk($base, 0, $trunkHeight);
		if($middle){
			$this->addCrown($base->add(0, $trunkHeight - 1, 0), $random);
		}

		$facing = $this->randomFacing($random);
		$branches = $crowns === 1 ? 0 : $crowns - ($middle ? 1 : 0);
		for($i = 0; $i < $branches; ++$i){
			$start = $base->add(0, $trunkHeight - 1 - $random->nextRange(0, 1), 0);
			$end = $this->addBranch($start, $i === 0 ? $facing : Facing::opposite($facing), $random->nextRange(2, 4), $random->nextRange(2, 4));
			$this->addCrown($end, $random);
		}
	}

	private function addCrown(Vector3 $top, Random $random) : void{
		$this->addLeaves($top->add(0, -1, 0), 3, $random);
		$this->addLeaves($top, 4, $random);
		$this->addLeaves($top->add(0, 1, 0), 4, $random);
		$this->addLeaves($top->add(0, 2, 0), 3, $random);
		$this->addLeaves($top->add(0, 3, 0), 1, $random);
		//a few leaves hang below the crown
		for($i = 0; $i < 10; ++$i){
			$this->addLeaves($top->add($random->nextRange(-3, 3), -2, $random->nextRange(-3, 3)), 0, $random);
		}
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		$this->placeDirt($base, $transaction);
	}
}
