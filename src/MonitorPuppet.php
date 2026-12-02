<?php

/*
 *
 *  ____  _             _         _____
 * | __ )| |_   _  __ _(_)_ __   |_   _|__  __ _ _ __ ___
 * |  _ \| | | | |/ _` | | '_ \    | |/ _ \/ _` | '_ ` _ \
 * | |_) | | |_| | (_| | | | | |   | |  __/ (_| | | | | | |
 * |____/|_|\__,_|\__, |_|_| |_|   |_|\___|\__,_|_| |_| |_|
 *                |___/
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * @author  Blugin team
 * @link    https://github.com/Blugin
 * @license https://www.gnu.org/licenses/lgpl-3.0 LGPL-3.0 License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 */

declare(strict_types=1);

namespace blugin\inventorymonitor;

use kim\present\cliententityutils\ClientEntity;
use pocketmine\entity\Skin;
use pocketmine\item\Item;
use pocketmine\network\mcpe\protocol\types\entity\EntityIds;
use pocketmine\network\mcpe\protocol\types\entity\EntityMetadataFlags;
use pocketmine\player\Player;

/**
 * A model that only one viewer sees, for the model of the monitor screen. It is not a real entity of the world: the
 * server only sends its packets to the viewer, so the target's emotes and movements are not shown. An online target is
 * a player with the target's skin; an offline target is a wither skeleton wearing the target's equipment, since the
 * saved skin is not drawn reliably. The screen's live_horse_renderer finds it by its actor id ({@see getActorId()}).
 */
final class MonitorPuppet{
    /** Blocks below the viewer's feet: the model is inside the ground, out of the world view, and still drawn by the UI */
    public const DEPTH = 3.0;

    /** The wither skeleton is 2.4 blocks tall; scaled to a player's 1.8, it fills the model box like a player */
    public const WITHER_SKELETON_SCALE = 0.75;

    private readonly ClientEntity $entity;

    /** @param Skin|null $skin null for a wither skeleton */
    public function __construct(
        private readonly Player $viewer,
        ?Skin $skin
    ){
        $position = $viewer->getPosition()->subtract(0, self::DEPTH, 0);
        $this->entity = $skin === null
            ? ClientEntity::actor(EntityIds::WITHER_SKELETON, $position)->setScale(self::WITHER_SKELETON_SCALE)
            : ClientEntity::human($skin, $position);
        $this->entity
            ->setFlag(EntityMetadataFlags::IMMOBILE)
            ->setFlag(EntityMetadataFlags::SILENT)
            ->setNameTag("")
            ->setBoundingBox(0.0, 0.0);
    }

    public function getActorId() : int{
        return $this->entity->getActorId();
    }

    /**
     * Shows the puppet to the viewer. A player's list entry is removed by the library
     * ({@see ClientEntity::LIST_ENTRY_TICKS} later), since the client loads the skin from it.
     *
     * @param list<Item> $equipment head, chest, legs, feet, main hand, off hand
     */
    public function spawn(array $equipment) : void{
        $this->update($equipment);
        $this->entity->spawnTo($this->viewer);
    }

    /**
     * Sends the equipment that changed since the last call.
     *
     * @param list<Item> $equipment head, chest, legs, feet, main hand, off hand
     */
    public function update(array $equipment) : void{
        $this->entity
            ->setArmor($equipment[0], $equipment[1], $equipment[2], $equipment[3])
            ->setMainHand($equipment[4])
            ->setOffHand($equipment[5]);
    }

    public function despawn() : void{
        $this->entity->despawnFrom($this->viewer);
    }
}
