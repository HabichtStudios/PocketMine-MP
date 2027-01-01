<?php

declare(strict_types=1);

namespace pocketmine\item;

use pocketmine\nbt\tag\CompoundTag;

use function str_replace;

/** Maps armour trim templates and materials, and stores the trim on armour. */
final class ArmorTrim{
	private const TAG_TRIM = "Trim";

	/** pattern names; the template item is "<name>_armor_trim_smithing_template" */
	public const PATTERNS = [
		"bolt", "coast", "dune", "eye", "flow", "host", "raiser", "rib", "sentry", "shaper",
		"silence", "snout", "spire", "tide", "vex", "ward", "wayfinder", "wild"
	];

	/** material => [item name, colour code] */
	public const MATERIALS = [
		"amethyst" => ["amethyst_shard", "§u"],
		"copper" => ["copper_ingot", "§n"],
		"diamond" => ["diamond", "§s"],
		"emerald" => ["emerald", "§q"],
		"gold" => ["gold_ingot", "§p"],
		"iron" => ["iron_ingot", "§i"],
		"lapis" => ["lapis_lazuli", "§t"],
		"netherite" => ["netherite_ingot", "§j"],
		"quartz" => ["quartz", "§h"],
		"redstone" => ["redstone", "§m"],
		"resin" => ["resin_brick", "§v"]
	];

	public static function getPattern(Item $template) : ?string{
		foreach(self::PATTERNS as $pattern){
			if(StringToItemParser::getInstance()->parse($pattern . "_armor_trim_smithing_template")?->getTypeId() === $template->getTypeId()){
				return $pattern;
			}
		}
		return null;
	}

	public static function getMaterial(Item $item) : ?string{
		foreach(self::MATERIALS as $material => [$itemName, ]){
			$parsed = StringToItemParser::getInstance()->parse($itemName) ?? StringToItemParser::getInstance()->parse(str_replace("quartz", "nether_quartz", $itemName));
			if($parsed?->getTypeId() === $item->getTypeId()){
				return $material;
			}
		}
		return null;
	}

	public static function apply(Armor $armor, string $pattern, string $material) : Armor{
		$result = (clone $armor)->setCount(1);
		$tag = $result->getNamedTag();
		$tag->setTag(self::TAG_TRIM, CompoundTag::create()
			->setString("Material", $material)
			->setString("Pattern", $pattern));
		$result->setNamedTag($tag);
		return $result;
	}
}
