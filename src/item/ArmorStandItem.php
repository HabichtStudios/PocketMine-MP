<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\entity\Location;
use pocketmine\entity\object\ArmorStand;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;

use function round;

class ArmorStandItem extends Item{

	public function getMaxStackSize() : int{ return 64; }

	public function onInteractBlock(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, array &$returnedItems) : ItemUseResult{
		if($face !== Facing::UP || $blockReplace->isSolid() || $blockReplace->getSide(Facing::UP)->isSolid()){
			return ItemUseResult::NONE;
		}
		$position = $blockReplace->getPosition();
		//face the player, snapped to 45 degrees
		$yaw = round(($player->getLocation()->getYaw() + 180) / 45) * 45;
		$stand = new ArmorStand(Location::fromObject($position->add(0.5, 0, 0.5), $position->getWorld(), $yaw % 360, 0));
		$stand->spawnToAll();
		$this->pop();
		return ItemUseResult::SUCCESS;
	}
}
