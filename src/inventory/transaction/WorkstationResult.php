<?php

declare(strict_types=1);

namespace pocketmine\inventory\transaction;

use pocketmine\item\Item;

final class WorkstationResult{
	/**
	 * @param Item[] $consumed exact items which must be removed from the workstation
	 */
	public function __construct(
		public readonly ?Item $output,
		public readonly array $consumed,
		public readonly int $xpLevelCost = 0,
		public readonly ?\Closure $onExecute = null
	){}
}
