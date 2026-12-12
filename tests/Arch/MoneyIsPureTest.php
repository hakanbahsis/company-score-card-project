<?php

/*
| Money is pure PHP: no framework class, facade, helper or Carbon (docs/architecture.md, Forbidden
| dependencies 1; spec 0002 R-10, AC-11). Scanned, because helpers and global aliases are invisible
| to class-dependency rules.
*/
const FRAMEWORK_IN_MONEY = '/Illuminate\\\\|Carbon|(?<![\w$>:\\\\])(?:app|resolve|config|collect|now|today|trans|__|session|request|DB|Str|Arr|Log|Cache)\s*(?:\(|::)/';

it('uses no framework code in the Money module', function () {
    $root = dirname(__DIR__, 2);
    $files = glob($root.'/app/Modules/Money/{,*/}*.php', GLOB_BRACE) ?: [];
    $offenders = [];

    expect($files)->not->toBeEmpty();

    foreach ($files as $file) {
        if (preg_match(FRAMEWORK_IN_MONEY, (string) file_get_contents($file))) {
            $offenders[] = basename($file);
        }
    }

    expect($offenders)->toBe([]);
});
