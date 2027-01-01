<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\block\Block;
use pocketmine\block\utils\DyeColor;
use pocketmine\entity\Location;
use pocketmine\entity\object\Cushion;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use function round;

class CushionItem extends Item{

	public function __construct(ItemIdentifier $identifier, string $name, private readonly DyeColor $cushionColor){
		parent::__construct($identifier, $name);
	}

	public function onInteractBlock(Player $player, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, array &$returnedItems) : ItemUseResult{
		if($face !== Facing::UP || $blockReplace->isSolid()){
			return ItemUseResult::NONE;
		}
		//sit exactly on top of the clicked surface (works on slabs too)
		$position = $blockClicked->getPosition()->add($clickVector->x, $clickVector->y, $clickVector->z);
		$position = new Vector3($blockClicked->getPosition()->x + 0.5, $position->y, $blockClicked->getPosition()->z + 0.5);
		$cushion = new Cushion(Location::fromObject($position, $player->getWorld(), (round($player->getLocation()->getYaw() / 90) * 90) % 360, 0), $this->cushionColor);
		$cushion->spawnToAll();
		$this->pop();
		return ItemUseResult::SUCCESS;
	}
}
