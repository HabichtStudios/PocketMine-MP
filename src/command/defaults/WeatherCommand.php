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

namespace pocketmine\command\defaults;

use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\command\utils\InvalidCommandSyntaxException;
use pocketmine\permission\DefaultPermissionNames;
use pocketmine\player\Player;
use pocketmine\world\World;
use function count;
use function strtolower;

class WeatherCommand extends VanillaCommand{

	public function __construct(){
		parent::__construct(
			"weather",
			"Changes the weather",
			"/weather <clear|rain|thunder|query> [seconds]"
		);
		$this->setPermission(DefaultPermissionNames::COMMAND_WEATHER);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args){
		if(count($args) < 1 || count($args) > 2){
			throw new InvalidCommandSyntaxException();
		}

		$world = $sender instanceof Player ? $sender->getWorld() : $sender->getServer()->getWorldManager()->getDefaultWorld();
		if(!$world instanceof World){
			return true;
		}
		$duration = isset($args[1]) ? $this->getBoundedInt($sender, $args[1], 1, 1_000_000) : null;
		if(isset($args[1]) && $duration === null){
			return true;
		}

		$type = strtolower($args[0]);
		if($type === "query"){
			$sender->sendMessage("Weather: " . ($world->isThundering() ? "thunder" : ($world->isRaining() ? "rain" : "clear")));
			return true;
		}
		[$raining, $thundering] = match($type){
			"clear" => [false, false],
			"rain" => [true, false],
			"thunder" => [true, true],
			default => throw new InvalidCommandSyntaxException()
		};

		if($world->setWeather($raining, $thundering, $duration === null ? null : $duration * 20)){
			Command::broadcastCommandMessage($sender, "Changed the weather to " . $type);
		}
		return true;
	}
}
