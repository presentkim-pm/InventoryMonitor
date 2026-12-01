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

namespace blugin\inventorymonitor\config;

use pocketmine\utils\Config;
use function array_filter;
use function array_values;
use function file_exists;
use function is_array;
use function is_bool;
use function is_string;

/**
 * Before 6.2.0 the command was configured in `config.yml` (`command.name`, `command.aliases`, `command.permission`).
 * It is `command.yml` now (libcommand), so the old values are carried over once, when `command.yml` does not exist yet.
 */
final class LegacyConfigMigrator{
    private function __construct(){}

    /**
     * @param string $dataFolder plugin data folder (with trailing slash)
     * @param string $label      id of the command in `command.yml`
     *
     * @return bool whether `command.yml` was written
     */
    public static function migrateCommand(string $dataFolder, string $label) : bool{
        $commandFile = $dataFolder . "command.yml";
        $configFile = $dataFolder . "config.yml";
        if(file_exists($commandFile) || !file_exists($configFile)){
            return false;
        }

        $old = (new Config($configFile, Config::YAML))->get("command");
        if(!is_array($old)){
            return false;
        }

        $data = [];
        if(is_string($old["name"] ?? null) && $old["name"] !== ""){
            $data["name"] = $old["name"];
        }
        if(is_string($old["permission"] ?? null) || is_bool($old["permission"] ?? null)){
            $permission = $old["permission"];
            $data["permission"] = is_bool($permission) ? ($permission ? "true" : "false") : $permission;
        }
        if(is_array($old["aliases"] ?? null)){
            $data["aliases"] = array_values(array_filter($old["aliases"], is_string(...)));
        }
        if($data === []){
            return false;
        }
        $data["name"] ??= "inventorymonitor";

        $config = new Config($commandFile, Config::YAML, [$label => $data]);
        $config->save();
        return true;
    }
}
