<?php

declare(strict_types=1);

namespace pocketmine\inventory\transaction;

use pocketmine\block\Anvil;
use pocketmine\block\BlockTypeIds;
use pocketmine\block\Planks;
use pocketmine\block\inventory\AnvilInventory;
use pocketmine\block\inventory\GrindstoneInventory;
use pocketmine\block\inventory\LoomInventory;
use pocketmine\block\inventory\SmithingTableInventory;
use pocketmine\block\utils\BannerPatternLayer;
use pocketmine\block\utils\BannerPatternType;
use pocketmine\crafting\SmithingRecipeList;
use pocketmine\data\bedrock\BannerPatternTypeIdMap;
use pocketmine\item\Armor;
use pocketmine\item\ArmorTrim;
use pocketmine\item\Banner;
use pocketmine\item\Durable;
use pocketmine\item\Dye;
use pocketmine\item\EnchantedBook;
use pocketmine\item\Item;
use pocketmine\item\ItemTypeIds;
use pocketmine\item\TieredTool;
use pocketmine\item\ToolTier;
use pocketmine\item\VanillaArmorMaterials;
use pocketmine\item\VanillaItems;
use pocketmine\item\enchantment\AvailableEnchantmentRegistry;
use pocketmine\item\enchantment\EnchantmentInstance;
use pocketmine\item\enchantment\IncompatibleEnchantmentRegistry;
use pocketmine\item\enchantment\VanillaEnchantments;
use pocketmine\player\Player;
use pocketmine\utils\Utils;
use pocketmine\world\sound\AnvilBreakSound;
use pocketmine\world\sound\AnvilUseSound;

use function ceil;
use function count;
use function in_array;
use function intdiv;
use function max;
use function min;
use function mt_rand;
use function strlen;

/**
 * Computes what anvils, grindstones, looms and smithing tables produce, entirely server-side.
 */
final class WorkstationCalculator{
	private const TAG_REPAIR_COST = "RepairCost";
	private const MAX_ANVIL_COST = 39;

	public static function anvil(Player $player, AnvilInventory $inventory, ?string $newName) : ?WorkstationResult{
		$input = $inventory->getItem(AnvilInventory::SLOT_INPUT);
		$material = $inventory->getItem(AnvilInventory::SLOT_MATERIAL);
		if($input->isNull()){
			return null;
		}

		$output = clone $input;
		$cost = 0;
		$materialUsed = 0;

		if(!$material->isNull()){
			if($output instanceof Durable && self::isRepairMaterial($output, $material)){
				$perUnit = max(1, intdiv($output->getMaxDurability(), 4));
				while($output->getDamage() > 0 && $materialUsed < $material->getCount()){
					$output->setDamage(max(0, $output->getDamage() - $perUnit));
					$materialUsed++;
					$cost++;
				}
				if($materialUsed === 0){
					return null;
				}
			}else{
				$book = $material instanceof EnchantedBook;
				if(!$book && $material->getTypeId() !== $input->getTypeId()){
					return null;
				}
				$materialUsed = 1;
				$changed = false;
				if(!$book && $output instanceof Durable && $material instanceof Durable && $output->getDamage() > 0){
					$max = $output->getMaxDurability();
					$uses = ($max - $output->getDamage()) + ($max - $material->getDamage()) + intdiv($max * 12, 100);
					$output->setDamage(max(0, $max - $uses));
					$cost += 2;
					$changed = true;
				}
				foreach($material->getEnchantments() as $enchantment){
					$type = $enchantment->getType();
					if(!$input instanceof EnchantedBook){
						if(!AvailableEnchantmentRegistry::getInstance()->isAvailableForItem($type, $input)){
							continue;
						}
					}
					foreach($output->getEnchantments() as $existing){
						if($existing->getType() !== $type && !IncompatibleEnchantmentRegistry::getInstance()->areCompatible($existing->getType(), $type)){
							$cost++;
							continue 2;
						}
					}
					$old = $output->getEnchantmentLevel($type);
					$new = $enchantment->getLevel();
					$level = $old === $new ? min($type->getMaxLevel(), $old + 1) : max($old, $new);
					if($level !== $old){
						$output->addEnchantment(new EnchantmentInstance($type, $level));
						$cost += $level * ($book ? 1 : 2);
						$changed = true;
					}
				}
				if(!$changed){
					return null;
				}
			}
		}

		$renamed = false;
		if($newName !== null && $newName !== $input->getCustomName()){
			if(strlen($newName) > 200){
				return null;
			}
			if($newName === ""){
				$output->clearCustomName();
			}else{
				$output->setCustomName($newName);
			}
			$renamed = true;
			$cost++;
		}
		if($materialUsed === 0 && !$renamed){
			return null;
		}

		$priorWork = $input->getNamedTag()->getInt(self::TAG_REPAIR_COST, 0);
		$cost += $priorWork + ($material->isNull() ? 0 : $material->getNamedTag()->getInt(self::TAG_REPAIR_COST, 0));
		if($player->hasFiniteResources() && $cost > self::MAX_ANVIL_COST){
			return null;
		}
		if($materialUsed > 0){
			$tag = $output->getNamedTag();
			$tag->setInt(self::TAG_REPAIR_COST, min(0x7fffff, $priorWork * 2 + 1));
			$output->setNamedTag($tag);
		}

		$consumed = [$input];
		if($materialUsed > 0){
			$consumed[] = (clone $material)->setCount($materialUsed);
		}

		return new WorkstationResult($output, $consumed, $cost, function() use ($inventory) : void{
			$position = $inventory->getHolder();
			$world = $position->getWorld();
			$block = $world->getBlock($position);
			if($block instanceof Anvil && Utils::getRandomFloat() < 0.12){
				if($block->getDamage() === Anvil::VERY_DAMAGED){
					$world->setBlock($position, \pocketmine\block\VanillaBlocks::AIR());
					$world->addSound($position, new AnvilBreakSound());
					return;
				}
				$world->setBlock($position, $block->setDamage($block->getDamage() + 1));
			}
			$world->addSound($position, new AnvilUseSound());
		});
	}

	private static function isRepairMaterial(Durable $item, Item $material) : bool{
		$id = $material->getTypeId();
		if($item instanceof TieredTool){
			return match($item->getTier()){
				ToolTier::WOOD => $material->getBlock() instanceof Planks,
				ToolTier::STONE => in_array($material->getBlock()->getTypeId(), [BlockTypeIds::COBBLESTONE, BlockTypeIds::BLACKSTONE, BlockTypeIds::COBBLED_DEEPSLATE], true),
				ToolTier::COPPER => $id === ItemTypeIds::COPPER_INGOT,
				ToolTier::IRON => $id === ItemTypeIds::IRON_INGOT,
				ToolTier::GOLD => $id === ItemTypeIds::GOLD_INGOT,
				ToolTier::DIAMOND => $id === ItemTypeIds::DIAMOND,
				ToolTier::NETHERITE => $id === ItemTypeIds::NETHERITE_INGOT,
			};
		}
		if($item instanceof Armor){
			$armor = $item->getMaterial();
			return match(true){
				$armor === VanillaArmorMaterials::LEATHER() => $id === ItemTypeIds::LEATHER,
				$armor === VanillaArmorMaterials::COPPER() => $id === ItemTypeIds::COPPER_INGOT,
				$armor === VanillaArmorMaterials::IRON(), $armor === VanillaArmorMaterials::CHAINMAIL() => $id === ItemTypeIds::IRON_INGOT,
				$armor === VanillaArmorMaterials::GOLD() => $id === ItemTypeIds::GOLD_INGOT,
				$armor === VanillaArmorMaterials::DIAMOND() => $id === ItemTypeIds::DIAMOND,
				$armor === VanillaArmorMaterials::NETHERITE() => $id === ItemTypeIds::NETHERITE_INGOT,
				default => false
			};
		}
		return false;
	}

	public static function grindstone(GrindstoneInventory $inventory) : ?WorkstationResult{
		$items = [];
		foreach([GrindstoneInventory::SLOT_INPUT, GrindstoneInventory::SLOT_ADDITIONAL] as $slot){
			$item = $inventory->getItem($slot);
			if(!$item->isNull()){
				$items[] = (clone $item)->setCount(1);
			}
		}
		if(count($items) === 0){
			return null;
		}
		if(count($items) === 2 && ($items[0]->getTypeId() !== $items[1]->getTypeId() || !$items[0] instanceof Durable)){
			return null;
		}

		$output = clone $items[0];
		$xp = 0;
		foreach($items as $item){
			foreach($item->getEnchantments() as $enchantment){
				if(!self::isCurse($enchantment)){
					$xp += $enchantment->getType()->getMinEnchantingPower($enchantment->getLevel());
				}
			}
		}
		if(count($items) === 2 && $output instanceof Durable && $items[1] instanceof Durable){
			$max = $output->getMaxDurability();
			$uses = ($max - $output->getDamage()) + ($max - $items[1]->getDamage()) + intdiv($max * 5, 100);
			$output->setDamage(max(0, $max - $uses));
			foreach($items[1]->getEnchantments() as $enchantment){
				if(self::isCurse($enchantment)){
					$output->addEnchantment($enchantment);
				}
			}
		}elseif(count($items[0]->getEnchantments()) === 0){
			return null;
		}
		foreach($output->getEnchantments() as $enchantment){
			if(!self::isCurse($enchantment)){
				$output->removeEnchantment($enchantment->getType());
			}
		}
		$tag = $output->getNamedTag();
		$tag->removeTag(self::TAG_REPAIR_COST);
		$output->setNamedTag($tag);
		if($output instanceof EnchantedBook && count($output->getEnchantments()) === 0){
			$book = VanillaItems::BOOK();
			if($output->hasCustomName()){
				$book->setCustomName($output->getCustomName());
			}
			$output = $book;
		}

		return new WorkstationResult($output, $items, 0, function() use ($inventory, $xp) : void{
			if($xp > 0){
				$position = $inventory->getHolder();
				$half = (int) ceil($xp / 2);
				$position->getWorld()->dropExperience($position->add(0.5, 0.5, 0.5), $half + mt_rand(0, max(0, $half - 1)));
			}
		});
	}

	private static function isCurse(EnchantmentInstance $enchantment) : bool{
		return $enchantment->getType() === VanillaEnchantments::VANISHING();
	}

	public static function loom(LoomInventory $inventory, string $patternId) : ?WorkstationResult{
		$banner = $inventory->getItem(LoomInventory::SLOT_BANNER);
		$dye = $inventory->getItem(LoomInventory::SLOT_DYE);
		$type = BannerPatternTypeIdMap::getInstance()->fromId($patternId);
		if(!$banner instanceof Banner || !$dye instanceof Dye || $type === null || count($banner->getPatterns()) >= 6){
			return null;
		}
		//these patterns can only be applied with the matching pattern item in the loom
		$patternItem = match($type){
			BannerPatternType::CREEPER => VanillaItems::CREEPER_BANNER_PATTERN(),
			BannerPatternType::SKULL => VanillaItems::SKULL_BANNER_PATTERN(),
			BannerPatternType::MOJANG => VanillaItems::MOJANG_BANNER_PATTERN(),
			BannerPatternType::FLOWER => VanillaItems::FLOWER_BANNER_PATTERN(),
			BannerPatternType::BRICKS => VanillaItems::FIELD_MASONED_BANNER_PATTERN(),
			BannerPatternType::CURLY_BORDER => VanillaItems::BORDURE_INDENTED_BANNER_PATTERN(),
			BannerPatternType::PIGLIN => VanillaItems::PIGLIN_BANNER_PATTERN(),
			BannerPatternType::GLOBE => VanillaItems::GLOBE_BANNER_PATTERN(),
			BannerPatternType::FLOW => VanillaItems::FLOW_BANNER_PATTERN(),
			BannerPatternType::GUSTER => VanillaItems::GUSTER_BANNER_PATTERN(),
			default => null
		};
		if($patternItem !== null && $inventory->getItem(LoomInventory::SLOT_PATTERN)->getTypeId() !== $patternItem->getTypeId()){
			return null;
		}

		$patterns = $banner->getPatterns();
		$patterns[] = new BannerPatternLayer($type, $dye->getColor());
		$output = (clone $banner)->setCount(1);
		$output->setPatterns($patterns);

		//the tag is cached on the item, so re-serialize it
		$output->setNamedTag($output->getNamedTag());

		return new WorkstationResult($output, [(clone $banner)->setCount(1), (clone $dye)->setCount(1)]);
	}

	public static function smithing(SmithingTableInventory $inventory) : ?WorkstationResult{
		$input = $inventory->getItem(SmithingTableInventory::SLOT_INPUT);
		$material = $inventory->getItem(SmithingTableInventory::SLOT_ADDITION);
		$template = $inventory->getItem(SmithingTableInventory::SLOT_TEMPLATE);
		foreach(SmithingRecipeList::getAll() as [$recipeTemplate, $recipeInput, $recipeAddition, $recipeOutput]){
			if(
				$template->getTypeId() === $recipeTemplate->getTypeId() &&
				$input->getTypeId() === $recipeInput->getTypeId() &&
				$material->getTypeId() === $recipeAddition->getTypeId()
			){
				$output = clone $recipeOutput;
				$output->setNamedTag($input->getNamedTag());
				if($output instanceof Durable && $input instanceof Durable){
					$output->setDamage($input->getDamage());
				}
				return new WorkstationResult($output, [
					(clone $input)->setCount(1),
					(clone $material)->setCount(1),
					(clone $template)->setCount(1)
				]);
			}
		}

		$pattern = ArmorTrim::getPattern($template);
		$trimMaterial = ArmorTrim::getMaterial($material);
		if($input instanceof Armor && $pattern !== null && $trimMaterial !== null){
			$output = ArmorTrim::apply($input, $pattern, $trimMaterial);
			if($output->equalsExact((clone $input)->setCount(1))){
				return null; //already has this trim
			}
			return new WorkstationResult($output, [
				(clone $input)->setCount(1),
				(clone $material)->setCount(1),
				(clone $template)->setCount(1)
			]);
		}
		return null;
	}
}
