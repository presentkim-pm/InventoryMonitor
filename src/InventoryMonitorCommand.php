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

declare(strict_types=1);

namespace blugin\inventorymonitor;

use kim\present\lib\command\BaseCommand;
use kim\present\lib\command\config\CommandConfigData;
use kim\present\lib\command\constraint\InGameConstraint;
use kim\present\lib\command\enum\Enum;
use kim\present\lib\command\overload\Overload;
use kim\present\lib\command\parameter\defaults\PlayerParameter;
use kim\present\lib\command\translator\ClosureMessageTranslator;
use kim\present\utils\playsound\FeedbackSounds;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

/**
 * `/inventorymonitor <player>`
 *
 * The player is completed from {@see Enum::PLAYERS_INCLUDE_OFFLINE}: the online players and the offline players that
 * have saved data, kept up to date by libcommand when players join.
 */
final class InventoryMonitorCommand extends BaseCommand{
    public static function create(InventoryMonitor $plugin) : self{
        $translator = new ClosureMessageTranslator(
            static function(string $id, array $params, ?CommandSender $sender) use ($plugin) : ?string{
                $translator = $plugin->getTranslator();
                $locale = $sender instanceof Player ? $sender->getLocale() : null;
                return $translator->hasKey($id, $locale) ? $translator->translate($id, $params, $locale) : null;
            }
        );
        $data = $plugin->getCommandConfig()->getData(InventoryMonitor::COMMAND_LABEL)
            ?? throw new \LogicException("command.yml has no " . InventoryMonitor::COMMAND_LABEL);
        return new self(InventoryMonitor::COMMAND_LABEL, $plugin, $data, $translator);
    }

    private function __construct(
        string $label,
        private readonly InventoryMonitor $plugin,
        CommandConfigData $configData,
        ClosureMessageTranslator $translator
    ){
        parent::__construct($label, $plugin, $configData, $translator);

        $this->addConstraint(new InGameConstraint());
        $this->addOverload((new Overload($this))
            ->addParameter((new PlayerParameter("player"))->setIncludeOffline(true)->setExact(false))
            ->setHandler(function(CommandSender $sender, array $args) : bool{
                $target = $args["player"] ?? null;
                if(!$sender instanceof Player || (!$target instanceof Player && !is_string($target))){
                    return false;
                }

                $name = $target instanceof Player ? $target->getName() : $target;
                $monitor = MonitorInstance::load($this->plugin, $name);
                if($monitor === null){
                    $this->sendMessage($sender, "commands.generic.player.notFound", [$name]);
                    return true;
                }
                $monitor->send($sender, $this->getMessage("monitor.title", [$monitor->getPlayerName()], $sender));
                return true;
            })
        );
    }

    /** A target that cannot be found is an error, whether libcommand or the monitor found out */
    public function sendMessage(CommandSender $sender, string $id, array $params = []) : void{
        parent::sendMessage($sender, $id, $params);
        if($id === "commands.generic.player.notFound" && $sender instanceof Player){
            $this->plugin->playFeedback($sender, FeedbackSounds::error());
        }
    }
}
