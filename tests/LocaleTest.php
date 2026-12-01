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

use PHPUnit\Framework\TestCase;
use function array_keys;
use function dirname;
use function parse_ini_file;
use function sort;

final class LocaleTest extends TestCase{

    /** @return array<string, string> */
    private function load(string $lang) : array{
        $parsed = parse_ini_file(dirname(__DIR__) . "/resources/locale/$lang.ini", false, INI_SCANNER_RAW);
        self::assertIsArray($parsed);
        return $parsed;
    }

    public function testEveryLanguageHasTheSameKeys() : void{
        $eng = array_keys($this->load("eng"));
        $kor = array_keys($this->load("kor"));
        sort($eng);
        sort($kor);
        self::assertSame($eng, $kor);
    }

    public function testKoreanUsesTheParticleSyntax() : void{
        $kor = $this->load("kor");
        self::assertSame("§a{%0}님이 접속했습니다", $kor["monitor.target.joined"]);
        self::assertSame("§7{%0}님이 나갔습니다", $kor["monitor.target.left"]);
        self::assertStringContainsString("{%0:은/는}", $kor["commands.generic.parameter.invalid"]);
    }
}
