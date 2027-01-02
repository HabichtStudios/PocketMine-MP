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

namespace pocketmine\item;

use pocketmine\block\VanillaBlocks;
use pocketmine\item\enchantment\AvailableEnchantmentRegistry;
use pocketmine\item\enchantment\Enchantment;
use pocketmine\item\enchantment\EnchantmentInstance;
use function array_rand;
use function count;
use function max;
use function mt_rand;

/**
 * Picks what is caught with a fishing rod, using the vanilla weights.
 */
final class FishingLoot{

	private function __construct(){
		//NOOP
	}

	public static function generate(int $luckLevel) : Item{
		$treasure = 5 + 2 * $luckLevel;
		$junk = max(0, 10 - 2 * $luckLevel);
		$fish = max(0, 85 - $luckLevel);

		$roll = mt_rand(1, $treasure + $junk + $fish);
		if($roll <= $treasure){
			return self::treasure();
		}
		return $roll <= $treasure + $junk ? self::junk() : self::fish();
	}

	private static function fish() : Item{
		$roll = mt_rand(1, 100);
		return match(true){
			$roll <= 60 => VanillaItems::RAW_FISH(),
			$roll <= 85 => VanillaItems::RAW_SALMON(),
			$roll <= 87 => VanillaItems::CLOWNFISH(),
			default => VanillaItems::PUFFERFISH()
		};
	}

	private static function treasure() : Item{
		return match(mt_rand(0, 5)){
			0 => self::randomlyEnchant(self::damaged(VanillaItems::BOW())),
			1 => self::randomlyEnchant(self::damaged(VanillaItems::FISHING_ROD())),
			2 => self::randomBook(),
			3 => VanillaItems::NAME_TAG(),
			4 => VanillaItems::NAUTILUS_SHELL(),
			default => VanillaItems::SADDLE()
		};
	}

	private static function junk() : Item{
		return match(mt_rand(0, 9)){
			0 => VanillaBlocks::LILY_PAD()->asItem(),
			1 => VanillaItems::BOWL(),
			2 => VanillaItems::LEATHER(),
			3 => self::damaged(VanillaItems::LEATHER_BOOTS()),
			4 => VanillaItems::ROTTEN_FLESH(),
			5 => VanillaItems::STICK(),
			6 => VanillaItems::STRING(),
			7 => VanillaItems::BONE(),
			8 => VanillaItems::INK_SAC()->setCount(10),
			default => VanillaBlocks::TRIPWIRE_HOOK()->asItem()
		};
	}

	private static function damaged(Durable $item) : Durable{
		$item->setDamage(mt_rand((int) ($item->getMaxDurability() * 0.25), (int) ($item->getMaxDurability() * 0.9)));
		return $item;
	}

	private static function randomBook() : Item{
		$enchantments = AvailableEnchantmentRegistry::getInstance()->getAll();
		$book = VanillaItems::ENCHANTED_BOOK();
		$book->addEnchantment(self::instance($enchantments[array_rand($enchantments)]));
		return $book;
	}

	private static function randomlyEnchant(Item $item) : Item{
		$enchantments = AvailableEnchantmentRegistry::getInstance()->getAllEnchantmentsForItem($item);
		if(count($enchantments) > 0){
			$item->addEnchantment(self::instance($enchantments[array_rand($enchantments)]));
		}
		return $item;
	}

	private static function instance(Enchantment $enchantment) : EnchantmentInstance{
		return new EnchantmentInstance($enchantment, mt_rand(1, $enchantment->getMaxLevel()));
	}
}
