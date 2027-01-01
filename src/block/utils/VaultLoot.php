<?php

declare(strict_types=1);

namespace pocketmine\block\utils;

use pocketmine\item\Item;
use pocketmine\item\VanillaItems;

use function array_rand;
use function mt_rand;

/** Simplified vault rewards (not the vanilla loot tables). */
final class VaultLoot{

	/** @return Item[] */
	public static function generate(bool $ominous) : array{
		$common = [
			VanillaItems::EMERALD()->setCount(mt_rand(2, 4)),
			VanillaItems::ARROW()->setCount(mt_rand(2, 8)),
			VanillaItems::IRON_INGOT()->setCount(mt_rand(1, 4)),
			VanillaItems::GOLDEN_CARROT()->setCount(mt_rand(1, 2)),
			VanillaItems::WIND_CHARGE()->setCount(mt_rand(1, 3))
		];
		$rare = $ominous ?
			[VanillaItems::DIAMOND()->setCount(mt_rand(2, 4)), VanillaItems::ENCHANTED_GOLDEN_APPLE(), VanillaItems::DIAMOND_CHESTPLATE()] :
			[VanillaItems::DIAMOND()->setCount(mt_rand(1, 2)), VanillaItems::GOLDEN_APPLE(), VanillaItems::DIAMOND_AXE()];

		return [
			$common[array_rand($common)],
			$common[array_rand($common)],
			$rare[array_rand($rare)]
		];
	}
}
