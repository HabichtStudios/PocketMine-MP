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

use pocketmine\block\utils\StaticSupportTrait;
use pocketmine\math\Facing;
use pocketmine\item\Item;
use pocketmine\block\utils\MossCarpetSide;
use pocketmine\data\runtime\RuntimeDataDescriber;

class PaleMossCarpet extends Flowable{
	protected MossCarpetSide $eastSide = MossCarpetSide::NONE;
	protected MossCarpetSide $northSide = MossCarpetSide::NONE;
	protected MossCarpetSide $southSide = MossCarpetSide::NONE;
	protected MossCarpetSide $westSide = MossCarpetSide::NONE;
	protected bool $upper = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->enum($this->eastSide);
		$w->enum($this->northSide);
		$w->enum($this->southSide);
		$w->enum($this->westSide);
		$w->bool($this->upper);
	}

	public function getEastSide() : MossCarpetSide{ return $this->eastSide; }

	/** @return $this */
	public function setEastSide(MossCarpetSide $eastSide) : self{
		$this->eastSide = $eastSide;
		return $this;
	}

	public function getNorthSide() : MossCarpetSide{ return $this->northSide; }

	/** @return $this */
	public function setNorthSide(MossCarpetSide $northSide) : self{
		$this->northSide = $northSide;
		return $this;
	}

	public function getSouthSide() : MossCarpetSide{ return $this->southSide; }

	/** @return $this */
	public function setSouthSide(MossCarpetSide $southSide) : self{
		$this->southSide = $southSide;
		return $this;
	}

	public function getWestSide() : MossCarpetSide{ return $this->westSide; }

	/** @return $this */
	public function setWestSide(MossCarpetSide $westSide) : self{
		$this->westSide = $westSide;
		return $this;
	}

	public function isUpper() : bool{ return $this->upper; }

	/** @return $this */
	public function setUpper(bool $upper) : self{
		$this->upper = $upper;
		return $this;
	}

	public function getFlameEncouragement() : int{
		return 15;
	}

	public function getFlammability() : int{
		return 100;
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return $this->upper ? [] : parent::getDropsForCompatibleTool($item);
	}

	use StaticSupportTrait;

	private function canBeSupportedAt(Block $block) : bool{
		return $block->getSide(Facing::DOWN)->getTypeId() !== BlockTypeIds::AIR;
	}
}
