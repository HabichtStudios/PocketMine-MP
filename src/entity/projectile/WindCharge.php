<?php

declare(strict_types=1);

namespace pocketmine\entity\projectile;

use pocketmine\block\Block;
use pocketmine\entity\Living;
use pocketmine\entity\NeverSavedWithChunkEntity;
use pocketmine\event\entity\ProjectileHitEvent;
use pocketmine\math\RayTraceResult;
use pocketmine\math\Vector3;
use pocketmine\world\particle\WindBurstParticle;
use pocketmine\world\sound\WindBurstSound;

use function max;

class WindCharge extends Throwable implements NeverSavedWithChunkEntity{
	private const RADIUS = 2.5;
	private const MAX_TICKS = 100;

	public static function getNetworkTypeId() : string{ return "minecraft:wind_charge_projectile"; }

	protected function getInitialDragMultiplier() : float{ return 0.0; }

	protected function getInitialGravity() : float{ return 0.0; }

	public function getResultDamage() : int{ return 1; }

	protected function entityBaseTick(int $tickDiff = 1) : bool{
		$hasUpdate = parent::entityBaseTick($tickDiff);
		if($this->ticksLived > self::MAX_TICKS){
			$this->flagForDespawn();
		}
		return $hasUpdate;
	}

	protected function onHit(ProjectileHitEvent $event) : void{
		$center = $event->getRayTraceResult()->getHitVector();
		$world = $this->getWorld();
		$world->addSound($center, new WindBurstSound());
		$world->addParticle($center, new WindBurstParticle());

		foreach($world->getEntities() as $entity){
			if($entity === $this || !$entity instanceof Living || $entity->getPosition()->distanceSquared($center) > self::RADIUS ** 2){
				continue;
			}
			$offset = $entity->getPosition()->add(0, 0.9, 0)->subtractVector($center);
			$strength = max(0.0, 1.0 - $offset->length() / (self::RADIUS + 1));
			$direction = $offset->lengthSquared() > 0 ? $offset->normalize() : new Vector3(0, 1, 0);
			$entity->setMotion($entity->getMotion()->add($direction->x * $strength, max(0.0, $direction->y) * $strength + 0.6 * $strength, $direction->z * $strength));
			$entity->resetFallDistance();
		}
	}

	protected function onHitBlock(Block $blockHit, RayTraceResult $hitResult) : void{
		parent::onHitBlock($blockHit, $hitResult);
		$this->flagForDespawn();
	}
}
