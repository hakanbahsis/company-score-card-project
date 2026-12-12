<?php

/*
| Removing the organization scope is allowed only inside the Tenancy module
| (docs/architecture.md, Forbidden dependencies 3; AC-9). Arch expectations cannot see method calls,
| so the source is scanned.
*/
it('removes global scopes only inside the Tenancy module', function () {
    $root = dirname(__DIR__, 2);
    $offenders = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/app', FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if (! str_ends_with($path, '.php') || str_contains($path, '/app/Modules/Tenancy/')) {
            continue;
        }

        if (preg_match('/withoutGlobalScopes?\s*\(/', (string) file_get_contents($path))) {
            $offenders[] = substr($path, strlen(str_replace('\\', '/', $root)) + 1);
        }
    }

    expect($offenders)->toBe([]);
});
