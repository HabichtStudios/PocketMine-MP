<?php

declare(strict_types=1);

namespace pocketmine\block\tile;

use pocketmine\block\BlockTypeIds;
use pocketmine\data\bedrock\EffectIdMap;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\math\Vector3;
use pocketmine\nbt\tag\CompoundTag;
use pocketmine\world\World;

use function abs;
use function in_array;

final class Beacon extends Spawnable{
	private const TAG_PRIMARY = "primary"; //TAG_Int
	private const TAG_SECONDARY = "secondary"; //TAG_Int
	public const UPDATE_INTERVAL = 80;

	private int $primaryEffect = 0;
	private int $secondaryEffect = 0;

	public function __construct(World $world, Vector3 $pos){
		parent::__construct($world, $pos);
		//effects must resume after the chunk is reloaded
		$world->scheduleDelayedBlockUpdate($this->position, self::UPDATE_INTERVAL);
	}

	protected function addAdditionalSpawnData(CompoundTag $nbt) : void{
		$nbt->setInt(self::TAG_PRIMARY, $this->primaryEffect);
		$nbt->setInt(self::TAG_SECONDARY, $this->secondaryEffect);
	}

	public function readSaveData(CompoundTag $nbt) : void{
		//TODO: PC uses Primary and Secondary (capitalized first letter), we don't read them here because the IDs would be different
		$this->primaryEffect = $nbt->getInt(self::TAG_PRIMARY, 0);
		$this->secondaryEffect = $nbt->getInt(self::TAG_SECONDARY, 0);
	}

	protected function writeSaveData(CompoundTag $nbt) : void{
		$nbt->setInt(self::TAG_PRIMARY, $this->primaryEffect);
		$nbt->setInt(self::TAG_SECONDARY, $this->secondaryEffect);
	}

	public function getPrimaryEffect() : int{ return $this->primaryEffect; }

	public function setPrimaryEffect(int $primaryEffect) : void{ $this->primaryEffect = $primaryEffect; }

	public function getSecondaryEffect() : int{ return $this->secondaryEffect; }

	public function setSecondaryEffect(int $secondaryEffect) : void{ $this->secondaryEffect = $secondaryEffect; }

	public static function isPayment(Item $item) : bool{
		return in_array($item->getTypeId(), [
			ItemTypeIds::IRON_INGOT, ItemTypeIds::GOLD_INGOT, ItemTypeIds::EMERALD,
			ItemTypeIds::DIAMOND, ItemTypeIds::NETHERITE_INGOT
		], true);
	}

	/** Number of complete pyramid layers below the beacon (0-4). */
	public function getPyramidLevel() : int{
		$world = $this->position->getWorld();
		$x = $this->position->getFloorX();
		$y = $this->position->getFloorY();
		$z = $this->position->getFloorZ();
		$valid = [BlockTypeIds::IRON, BlockTypeIds::GOLD, BlockTypeIds::DIAMOND, BlockTypeIds::EMERALD, BlockTypeIds::NETHERITE];
		for($level = 1; $level <= 4; $level++){
			if($y - $level < $world->getMinY()){
				return $level - 1;
			}
			for($dx = -$level; $dx <= $level; $dx++){
				for($dz = -$level; $dz <= $level; $dz++){
					if(!in_array($world->getBlockAt($x + $dx, $y - $level, $z + $dz)->getTypeId(), $valid, true)){
						return $level - 1;
					}
				}
			}
		}
		return 4;
	}

	public function hasClearSky() : bool{
		$world = $this->position->getWorld();
		$x = $this->position->getFloorX();
		$z = $this->position->getFloorZ();
		for($y = $this->position->getFloorY() + 1; $y < $world->getMaxY(); $y++){
			$block = $world->getBlockAt($x, $y, $z);
			if(!$block->isTransparent() && $block->getTypeId() !== BlockTypeIds::BEDROCK){
				return false;
			}
		}
		return true;
	}

	public function isValidChoice(int $primaryId, int $secondaryId) : bool{
		$level = $this->getPyramidLevel();
		$map = EffectIdMap::getInstance();
		$primary = $map->fromId($primaryId);
		$allowed = [
			[VanillaEffects::SPEED(), 1], [VanillaEffects::HASTE(), 1],
			[VanillaEffects::RESISTANCE(), 2], [VanillaEffects::JUMP_BOOST(), 2],
			[VanillaEffects::STRENGTH(), 3]
		];
		$primaryOk = false;
		foreach($allowed as [$effect, $required]){
			if($primary === $effect && $level >= $required){
				$primaryOk = true;
			}
		}
		if(!$primaryOk){
			return false;
		}
		if($secondaryId === 0){
			return true;
		}
		$secondary = $map->fromId($secondaryId);
		return $level === 4 && ($secondary === VanillaEffects::REGENERATION() || $secondary === $primary);
	}

	public function activate(int $primaryId, int $secondaryId) : void{
		$this->primaryEffect = $primaryId;
		$this->secondaryEffect = $secondaryId;
		$this->clearSpawnCompoundCache();
		$this->position->getWorld()->setBlock($this->position, $this->getBlock());
		$this->applyEffects();
	}

	public function applyEffects() : void{
		$level = $this->getPyramidLevel();
		$map = EffectIdMap::getInstance();
		$primary = $map->fromId($this->primaryEffect);
		if($level === 0 || $primary === null || !$this->hasClearSky()){
			return;
		}
		$secondary = $level === 4 ? $map->fromId($this->secondaryEffect) : null;
		$range = 10 + 10 * $level;
		$duration = (9 + 2 * $level) * 20;

		foreach($this->position->getWorld()->getPlayers() as $player){
			$pos = $player->getPosition();
			if(abs($pos->x - $this->position->x) > $range || abs($pos->z - $this->position->z) > $range || $pos->y < $this->position->y - $range){
				continue;
			}
			$player->getEffects()->add(new EffectInstance($primary, $duration, $secondary === $primary ? 1 : 0, true, true));
			if($secondary !== null && $secondary !== $primary){
				$player->getEffects()->add(new EffectInstance($secondary, $duration, 0, true, true));
			}
		}
	}
}
