<?php

/*
| Removing the organization scope, or reaching the query builder or connection underneath it, is
| allowed only inside the Tenancy module (docs/architecture.md, Forbidden dependencies 3; AC-9).
| Arch expectations cannot see method calls or the global `DB` alias, so the source is scanned.
*/
const SCOPE_BYPASS = '/withoutGlobalScopes?\s*\(|newQueryWithoutScopes?\s*\(|->toBase\s*\(|->getQuery\s*\(|(?<!\w)DB::|app\(\s*[\'"]db[\'"]/';

it('bypasses the organization scope only inside the Tenancy module', function () {
    $root = dirname(__DIR__, 2);
    $offenders = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if (! str_ends_with($path, '.php') || str_contains($path, '/app/Modules/Tenancy/')) {
            continue;
        }

        if (preg_match(SCOPE_BYPASS, (string) file_get_contents($path))) {
            $offenders[] = substr($path, strlen(str_replace('\\', '/', $root)) + 1);
        }
    }

    expect($offenders)->toBe([]);
});
