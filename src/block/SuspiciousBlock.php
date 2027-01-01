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

use pocketmine\block\tile\BrushableBlock;
use pocketmine\block\utils\Fallable;
use pocketmine\block\utils\FallableTrait;
use pocketmine\entity\object\FallingBlock;
use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\Durable;
use pocketmine\item\VanillaItems;
use pocketmine\math\Vector3;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\player\Player;
use pocketmine\world\sound\BrushSound;
use function array_rand;
use pocketmine\world\particle\BlockBreakParticle;
use pocketmine\world\sound\BlockBreakSound;
use pocketmine\data\runtime\RuntimeDataDescriber;

class SuspiciousBlock extends Opaque implements Fallable{
	protected int $brushedProgress = 0;
	protected bool $hanging = false;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->boundedIntAuto(0, 3, $this->brushedProgress);
		$w->bool($this->hanging);
	}

	public function getBrushedProgress() : int{ return $this->brushedProgress; }

	/** @return $this */
	public function setBrushedProgress(int $brushedProgress) : self{
		if($brushedProgress < 0 || $brushedProgress > 3){
			throw new \InvalidArgumentException("BrushedProgress must be in range 0 ... 3");
		}
		$this->brushedProgress = $brushedProgress;
		return $this;
	}

	public function isHanging() : bool{ return $this->hanging; }

	/** @return $this */
	public function setHanging(bool $hanging) : self{
		$this->hanging = $hanging;
		return $this;
	}

	use FallableTrait;

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		if($player === null || $item->getTypeId() !== ItemTypeIds::BRUSH){
			return false;
		}
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if(!$tile instanceof BrushableBlock){
			$tile = new BrushableBlock($world, $this->position);
			$world->addTile($tile);
		}
		$tick = $world->getServer()->getTick();
		if($tick - $tile->getLastBrushTick() < 8){
			return true;
		}
		$tile->setLastBrushTick($tick);

		if($this->brushedProgress < 3){
			$this->brushedProgress++;
			$world->addSound($this->position, new BrushSound(LevelSoundEvent::BRUSH));
			$world->setBlock($this->position, $this);
			return true;
		}

		$loot = $tile->getItem();
		if($loot === null){
			$table = [
				VanillaItems::COAL(), VanillaItems::STICK(), VanillaItems::WHEAT(), VanillaItems::BRICK(),
				VanillaItems::CLAY(), VanillaItems::EMERALD(), VanillaItems::GOLD_NUGGET()
			];
			$loot = $table[array_rand($table)];
		}
		$drop = $this->position->getSide($face)->add(0.5, 0.25, 0.5);
		$world->addSound($this->position, new BrushSound(LevelSoundEvent::BRUSH_COMPLETED));
		$world->setBlock($this->position, $this->getTypeId() === BlockTypeIds::SUSPICIOUS_SAND ? VanillaBlocks::SAND() : VanillaBlocks::GRAVEL());
		$world->dropItem($drop, $loot);
		if($item instanceof Durable && $player->hasFiniteResources()){
			$item->applyDamage(1);
		}
		return true;
	}

	public function onHitGround(FallingBlock $blockEntity) : bool{
		$position = $blockEntity->getPosition();
		$position->getWorld()->addParticle($position, new BlockBreakParticle($this));
		$position->getWorld()->addSound($position, new BlockBreakSound($this));
		//suspicious blocks break instead of landing
		return false;
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return [];
	}

	public function isAffectedBySilkTouch() : bool{
		return false;
	}
}
