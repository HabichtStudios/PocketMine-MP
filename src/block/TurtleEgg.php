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

use pocketmine\block\utils\EggCrackState;
use pocketmine\block\utils\TurtleEggCount;
use pocketmine\data\runtime\RuntimeDataDescriber;

class TurtleEgg extends Transparent{
	protected EggCrackState $crackedState = EggCrackState::NO_CRACKS;
	protected TurtleEggCount $eggCount = TurtleEggCount::ONE_EGG;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->enum($this->crackedState);
		$w->enum($this->eggCount);
	}

	public function getCrackedState() : EggCrackState{ return $this->crackedState; }

	/** @return $this */
	public function setCrackedState(EggCrackState $crackedState) : self{
		$this->crackedState = $crackedState;
		return $this;
	}

	public function getEggCount() : TurtleEggCount{ return $this->eggCount; }

	/** @return $this */
	public function setEggCount(TurtleEggCount $eggCount) : self{
		$this->eggCount = $eggCount;
		return $this;
	}
}
