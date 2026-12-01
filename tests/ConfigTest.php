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

namespace blugin\inventorymonitor\tests;

use blugin\inventorymonitor\config\LegacyConfigMigrator;
use blugin\inventorymonitor\config\PluginConfig;
use PHPUnit\Framework\TestCase;
use pocketmine\utils\Config;
use function bin2hex;
use function file_exists;
use function file_put_contents;
use function function_exists;
use function glob;
use function mkdir;
use function rmdir;
use function random_bytes;
use function sys_get_temp_dir;
use function unlink;

final class ConfigTest extends TestCase{
    private string $dir;


    protected function setUp() : void{
        if(!function_exists('yaml_parse')){
            self::markTestSkipped('ext-yaml is not available');
        }
        $this->dir = sys_get_temp_dir() . "/inventorymonitor-" . bin2hex(random_bytes(4)) . "/";
        mkdir($this->dir);
    }

    protected function tearDown() : void{
        if(!isset($this->dir)){
            return;
        }
        foreach(glob($this->dir . "*") ?: [] as $file){
            unlink($file);
        }
        rmdir($this->dir);
    }

    public function testOldCommandSettingsAreCarriedOver() : void{
        file_put_contents($this->dir . "config.yml", "settings:\n  language: kor\ncommand:\n  name: im\n  permission: true\n  aliases: [a, b]\n");
        self::assertTrue(LegacyConfigMigrator::migrateCommand($this->dir, "inventorymonitor"));

        $data = (new Config($this->dir . "command.yml", Config::YAML))->get("inventorymonitor");
        self::assertSame(["name" => "im", "permission" => "true", "aliases" => ["a", "b"]], $data);
    }

    public function testExistingCommandFileIsKept() : void{
        file_put_contents($this->dir . "config.yml", "command:\n  name: im\n");
        file_put_contents($this->dir . "command.yml", "inventorymonitor:\n  name: keep\n");
        self::assertFalse(LegacyConfigMigrator::migrateCommand($this->dir, "inventorymonitor"));
        self::assertSame("keep", (new Config($this->dir . "command.yml", Config::YAML))->getNested("inventorymonitor.name"));
    }

    public function testNewConfigHasNothingToMigrate() : void{
        file_put_contents($this->dir . "config.yml", "feedback-sound: true\n");
        self::assertFalse(LegacyConfigMigrator::migrateCommand($this->dir, "inventorymonitor"));
        self::assertFalse(file_exists($this->dir . "command.yml"));
    }

    public function testFeedbackSoundDefaultsToOn() : void{
        file_put_contents($this->dir . "config.yml", "command:\n  name: im\n");
        self::assertTrue(PluginConfig::fromConfig(new Config($this->dir . "config.yml", Config::YAML))->feedbackSound);
        file_put_contents($this->dir . "config.yml", "feedback-sound: false\n");
        self::assertFalse(PluginConfig::fromConfig(new Config($this->dir . "config.yml", Config::YAML))->feedbackSound);
    }
}
