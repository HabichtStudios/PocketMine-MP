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

use pocketmine\block\tile\Vault as TileVault;
use pocketmine\block\utils\VaultLoot;
use pocketmine\item\ItemTypeIds;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\world\sound\VaultSound;
use pocketmine\block\utils\HorizontalFacing;
use pocketmine\block\utils\HorizontalFacingTrait;
use pocketmine\block\utils\VaultState;
use pocketmine\data\runtime\RuntimeDataDescriber;
use pocketmine\item\Item;
use pocketmine\math\Facing;
use pocketmine\math\Vector3;
use pocketmine\player\Player;
use pocketmine\world\BlockTransaction;

class Vault extends Transparent implements HorizontalFacing{
	use HorizontalFacingTrait{
		HorizontalFacingTrait::describeBlockOnlyState as private describeHorizontalFacingTrait;
	}

	protected bool $ominous = false;
	protected VaultState $vaultState = VaultState::INACTIVE;

	protected function describeBlockOnlyState(RuntimeDataDescriber $w) : void{
		$w->horizontalFacing($this->facing);
		$w->bool($this->ominous);
		$w->enum($this->vaultState);
	}

	public function isOminous() : bool{ return $this->ominous; }

	/** @return $this */
	public function setOminous(bool $ominous) : self{
		$this->ominous = $ominous;
		return $this;
	}

	public function getVaultState() : VaultState{ return $this->vaultState; }

	/** @return $this */
	public function setVaultState(VaultState $vaultState) : self{
		$this->vaultState = $vaultState;
		return $this;
	}

	public function place(BlockTransaction $tx, Item $item, Block $blockReplace, Block $blockClicked, int $face, Vector3 $clickVector, ?Player $player = null) : bool{
		if($player !== null){
			$this->facing = Facing::opposite($player->getHorizontalFacing());
		}
		return parent::place($tx, $item, $blockReplace, $blockClicked, $face, $clickVector, $player);
	}

	public function onInteract(Item $item, int $face, Vector3 $clickVector, ?Player $player = null, array &$returnedItems = []) : bool{
		$keyType = $this->ominous ? ItemTypeIds::OMINOUS_TRIAL_KEY : ItemTypeIds::TRIAL_KEY;
		if($player === null || $item->getTypeId() !== $keyType){
			return false;
		}
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if(!$tile instanceof TileVault){
			$tile = new TileVault($world, $this->position);
			$world->addTile($tile);
		}
		$uuid = $player->getUniqueId()->toString();
		if($tile->hasRewarded($uuid) || $tile->hasPendingItems()){
			$world->addSound($this->position, new VaultSound(LevelSoundEvent::VAULT_INSERT_ITEM_FAIL));
			return true;
		}

		$tile->reward($uuid, VaultLoot::generate($this->ominous));
		$item->pop();
		$this->vaultState = VaultState::UNLOCKING;
		$world->setBlock($this->position, $this);
		$world->addSound($this->position, new VaultSound(LevelSoundEvent::VAULT_INSERT_ITEM));
		$world->scheduleDelayedBlockUpdate($this->position, 20);
		return true;
	}

	public function onScheduledUpdate() : void{
		$world = $this->position->getWorld();
		$tile = $world->getTile($this->position);
		if(!$tile instanceof TileVault){
			return;
		}
		$old = $this->vaultState;
		$next = $tile->takeNextItem();
		if($next !== null){
			$this->vaultState = VaultState::EJECTING;
			$world->dropItem($this->position->add(0.5, 1.1, 0.5), $next, new Vector3(0, 0.2, 0));
			$world->addSound($this->position, new VaultSound(LevelSoundEvent::VAULT_EJECT_ITEM));
		}else{
			$near = false;
			foreach($world->getPlayers() as $player){
				if($player->getPosition()->distanceSquared($this->position) <= 16 && !$tile->hasRewarded($player->getUniqueId()->toString())){
					$near = true;
					break;
				}
			}
			$this->vaultState = $near ? VaultState::ACTIVE : VaultState::INACTIVE;
			if($old !== $this->vaultState){
				$world->addSound($this->position, new VaultSound($near ? LevelSoundEvent::VAULT_ACTIVATE : LevelSoundEvent::VAULT_DEACTIVATE));
			}
		}
		if($old !== $this->vaultState){
			$world->setBlock($this->position, $this);
		}
		$world->scheduleDelayedBlockUpdate($this->position, 20);
	}

	public function getLightLevel() : int{
		return $this->vaultState === VaultState::INACTIVE ? 6 : 12;
	}

	public function getDropsForCompatibleTool(Item $item) : array{
		return [];
	}
}
