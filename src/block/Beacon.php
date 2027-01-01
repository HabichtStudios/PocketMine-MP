<?php

declare(strict_types=1);

namespace pocketmine\block;

use pocketmine\block\inventory\BeaconInventory;
use pocketmine\block\tile\Beacon as TileBeacon;
use pocketmine\item\Item;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

final class Beacon extends Transparent{

	public function getLightLevel() : int{
		return 15;
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		$player?->setCurrentWindow(new BeaconInventory($this->position));
		return true;
	}

	public function onScheduledUpdate() : void{
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if($tile instanceof TileBeacon){
			$tile->applyEffects();
			$world->scheduleDelayedBlockUpdate($this->position, TileBeacon::UPDATE_INTERVAL);
		}
	}
}
