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

use blugin\inventorymonitor\config\LegacyConfigMigrator;
use blugin\inventorymonitor\config\PluginConfig;
use kim\present\cliententityutils\ClientEntities;
use kim\present\lib\command\completion\CompletionRegistry;
use kim\present\lib\command\config\CommandConfigTrait;
use kim\present\libcontainer\LibContainer;
use kim\present\libcontainer\ui\Screen;
use kim\present\libcontainer\ui\Screens;
use kim\present\libmultilingual\traits\MultilingualPluginModifiableTrait;
use kim\present\register\resourcepack\ResourcePackRegister;
use pocketmine\event\Listener;
use kim\present\utils\playsound\FeedbackPreferences;
use kim\present\utils\playsound\FeedbackSounds;
use kim\present\utils\playsound\PlaySound;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerPreLoginEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\player\Player;
use pocketmine\plugin\PluginBase;
use pocketmine\resourcepacks\ResourcePackException;
use function strtolower;
use function time;

final class InventoryMonitor extends PluginBase implements Listener{
    use MultilingualPluginModifiableTrait;
    use CommandConfigTrait;

    public const PERMISSION_MAIN = "inventorymonitor.cmd";

    /** Id of the command in `command.yml` */
    public const COMMAND_LABEL = "inventorymonitor";

    private static ?self $instance = null;

    public static function getInstance() : self{
        return self::$instance ?? throw new \LogicException("InventoryMonitor is not loaded");
    }

    /** Folder of the bundled resource pack in `resources/` */
    public const RESOURCE_PACK = "pack";

    /** Seconds the viewers of a player who is logging in are remembered */
    private const LOGIN_TIMEOUT = 60;

    private PluginConfig $pluginConfig;

    /** @var array<string, array{int, Player[]}> lower-cased name of a player who is logging in => [time, viewers] */
    private array $pendingViewers = [];

    protected function onLoad() : void{
        self::$instance = $this;
    }

    protected function onEnable() : void{
        LibContainer::register($this);
        ClientEntities::register($this);

        //The screen the bundled resource pack draws, see MonitorSlots
        if(!Screens::has(MonitorSlots::SCREEN_KEY)){
            Screens::register(new Screen(MonitorSlots::SCREEN_KEY, MonitorSlots::SIZE));
        }

        //Send the bundled resource pack to every player, and require it: the screen is only drawn with it
        try{
            //Unregistered again when the plugin is disabled
            ResourcePackRegister::bindFromResource($this, self::RESOURCE_PACK, required: true);
        }catch(ResourcePackException | \InvalidArgumentException $e){
            $this->getLogger()->error("Unable to register the resource pack: " . $e->getMessage());
            $this->getServer()->getPluginManager()->disablePlugin($this);
            return;
        }

        //Load config file
        $this->saveDefaultConfig();
        $this->reloadConfig();
        $this->pluginConfig = PluginConfig::fromConfig($this->getConfig());

        //The command was configured in config.yml before 6.2.0
        if(LegacyConfigMigrator::migrateCommand($this->getDataFolder(), self::COMMAND_LABEL)){
            $this->getLogger()->notice("Moved the command settings of config.yml to command.yml");
        }

        //Completes the players (online and offline) in the clients
        CompletionRegistry::getInstance()->activate($this);
        $this->getServer()->getCommandMap()->register($this->getName(), InventoryMonitorCommand::create($this));

        //Lets the players switch the feedback sounds with /feedbacksound (only one plugin registers it)
        FeedbackPreferences::registerCommand($this);

        $this->getServer()->getPluginManager()->registerEvents($this, $this);
    }

    protected function onDisable() : void{
        foreach(MonitorInstance::all() as $monitor){
            $monitor->closeAll();
        }
    }

    /**
     * The player data is loaded after the pre-login event, so the offline data being edited has to be saved before.
     * The viewers hear about it when the player has joined.
     *
     * @priority MONITOR
     */
    public function onPlayerPreLoginEvent(PlayerPreLoginEvent $event) : void{
        $name = $event->getPlayerInfo()->getUsername();
        $viewers = MonitorInstance::get($name)?->closeAll() ?? [];
        if($viewers !== []){
            $this->pendingViewers[strtolower($name)] = [time(), $viewers];
        }
    }

    /** @priority MONITOR */
    public function onPlayerJoinEvent(PlayerJoinEvent $event) : void{
        $name = $event->getPlayer()->getName();
        [$time, $viewers] = $this->pendingViewers[strtolower($name)] ?? [0, []];
        unset($this->pendingViewers[strtolower($name)]);
        if(time() - $time <= self::LOGIN_TIMEOUT){
            $this->notifyViewers($viewers, $name, "monitor.target.joined", FeedbackSounds::toggleOn());
        }
    }

    /** @priority MONITOR */
    public function onPlayerQuitEvent(PlayerQuitEvent $event) : void{
        $name = $event->getPlayer()->getName();
        $viewers = MonitorInstance::get($name)?->closeAll() ?? [];
        $this->notifyViewers($viewers, $name, "monitor.target.left", FeedbackSounds::toggleOff());
    }

    /** @param Player[] $viewers */
    private function notifyViewers(array $viewers, string $name, string $messageId, PlaySound $sound) : void{
        foreach($viewers as $viewer){
            if($viewer->isOnline()){
                $viewer->sendActionBarMessage($this->translate($messageId, [$name], $viewer));
                $this->playFeedback($viewer, $sound);
            }
        }
    }

    public function getPluginConfig() : PluginConfig{
        return $this->pluginConfig;
    }

    /** Plays the sound to the player, unless `feedback-sound` is off */
    public function playFeedback(Player $player, PlaySound $sound) : void{
        if($this->pluginConfig->feedbackSound && $player->isConnected()){
            $sound->send($player);
        }
    }
}
