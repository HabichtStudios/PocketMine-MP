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

class PaleOakTree extends CanopyOakTree{

	public function __construct(){
		parent::__construct(VanillaBlocks::PALE_OAK_LOG(), VanillaBlocks::PALE_OAK_LEAVES());
	}

	protected function decorate(Vector3 $base, int $height, Random $random, BlockTransaction $transaction) : void{
		parent::decorate($base, $height, $random, $transaction);

		//strands of hanging moss below the crown
		$leaves = [];
		foreach($transaction->getBlocks() as [$x, $y, $z, $block]){
			if($block->getTypeId() === BlockTypeIds::PALE_OAK_LEAVES){
				$leaves[] = [$x, $y, $z];
			}
		}
		foreach($leaves as [$x, $y, $z]){
			if($random->nextBoundedInt(7) !== 0){
				continue;
			}
			$length = $random->nextRange(1, 3);
			for($i = 1; $i <= $length && $transaction->fetchBlockAt($x, $y - $i, $z)->getTypeId() === BlockTypeIds::AIR; ++$i){
				$tip = $i === $length || $transaction->fetchBlockAt($x, $y - $i - 1, $z)->getTypeId() !== BlockTypeIds::AIR;
				$transaction->addBlockAt($x, $y - $i, $z, VanillaBlocks::PALE_HANGING_MOSS()->setTip($tip));
			}
		}
	}
}
