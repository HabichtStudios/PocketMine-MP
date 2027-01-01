<?php

declare(strict_types=1);

namespace pocketmine\inventory\transaction;

use pocketmine\item\Item;
use pocketmine\player\Player;

use function count;

class WorkstationTransaction extends InventoryTransaction{

	public function __construct(
		Player $source,
		private readonly WorkstationResult $result
	){
		parent::__construct($source);
	}

	public function validate() : void{
		$outputs = [];
		$inputs = [];
		$this->matchItems($outputs, $inputs);

		$expected = $this->result->output;
		if($expected === null ? count($outputs) !== 0 : (count($outputs) !== 1 || !$outputs[0]->equalsExact($expected))){
			throw new TransactionValidationException("Invalid output item");
		}

		$remaining = $this->result->consumed;
		foreach($inputs as $input){
			foreach($remaining as $k => $item){
				if($item->equalsExact($input)){
					unset($remaining[$k]);
					continue 2;
				}
			}
			throw new TransactionValidationException("Unexpected input item");
		}
		if(count($remaining) !== 0){
			throw new TransactionValidationException("Not all required input items were consumed");
		}

		if($this->source->hasFiniteResources() && $this->source->getXpManager()->getXpLevel() < $this->result->xpLevelCost){
			throw new TransactionValidationException("Not enough XP levels");
		}
	}

	public function execute() : void{
		parent::execute();

		if($this->source->hasFiniteResources() && $this->result->xpLevelCost > 0){
			$this->source->getXpManager()->subtractXpLevels($this->result->xpLevelCost);
		}
		if($this->result->onExecute !== null){
			($this->result->onExecute)();
		}
	}
}
