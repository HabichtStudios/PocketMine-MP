<?php

declare(strict_types=1);

namespace pocketmine\crafting;

use pocketmine\item\Item;
use pocketmine\item\StringToItemParser;

use function file_get_contents;
use function json_decode;
use function str_replace;
use const JSON_THROW_ON_ERROR;

/**
 * Smithing transform recipes (netherite upgrades) from BedrockData. Armour trims are not supported yet.
 */
final class SmithingRecipeList{
	/** @var Item[][]|null */
	private static ?array $recipes = null;

	/**
	 * @return Item[][] list of [template, input, addition, output]
	 * @phpstan-return list<array{Item, Item, Item, Item}>
	 */
	public static function getAll() : array{
		if(self::$recipes === null){
			self::$recipes = [];
			$raw = file_get_contents(\pocketmine\BEDROCK_DATA_PATH . "recipes/smithing.json");
			if($raw === false){
				throw new \RuntimeException("Missing smithing recipe data");
			}
			$parser = StringToItemParser::getInstance();
			$parse = fn(string $name) : ?Item => $parser->parse(str_replace("minecraft:", "", $name));
			foreach(json_decode($raw, true, flags: JSON_THROW_ON_ERROR) as $data){
				$template = $parse($data["template"]["name"]);
				$input = $parse($data["input"]["name"]);
				$addition = $parse($data["addition"]["name"]);
				$output = $parse($data["output"]);
				if($template !== null && $input !== null && $addition !== null && $output !== null){
					self::$recipes[] = [$template, $input, $addition, $output];
				}
			}
		}
		return self::$recipes;
	}
}
