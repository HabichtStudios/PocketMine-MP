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
use pocketmine\utils\Random;
use pocketmine\world\BlockTransaction;

class PaleOakTree extends RoundCanopyTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::PALE_OAK_LOG(), VanillaBlocks::PALE_OAK_LEAVES(), 6, 2);
		$this->trunkWidth = 2;
	}

	protected function getCanopyLayers() : array{
		return [-2 => 3, -1 => 3, 0 => 2, 1 => 1];
	}

	protected function decorate(int $x, int $topY, int $z, Random $random, BlockTransaction $transaction) : void{
		for($xx = $x - 3; $xx <= $x + 4; ++$xx){
			for($zz = $z - 3; $zz <= $z + 4; ++$zz){
				//hanging moss grows below some of the lowest leaves
				if(
					$random->nextBoundedInt(6) === 0 &&
					$transaction->fetchBlockAt($xx, $topY - 2, $zz)->hasSameTypeId($this->leafBlock) &&
					$transaction->fetchBlockAt($xx, $topY - 3, $zz)->canBeReplaced()
				){
					$transaction->addBlockAt($xx, $topY - 3, $zz, VanillaBlocks::PALE_HANGING_MOSS()->setTip(true));
				}
			}
		}
	}
}
