<?php

/*
| Removing the organization scope, or reaching the query builder or connection underneath it, is
| allowed only inside the Tenancy module (docs/architecture.md, Forbidden dependencies 3; spec 0001
| AC-9, spec 0002 AC-11 / R-11, B-12). Arch expectations cannot see method calls, the global `DB`
| alias or a container lookup by name, so the source is scanned: application code, routes and views.
*/
const SCOPE_BYPASS = [
    'scope removal' => '/withoutGlobalScopes?\s*\(|newQueryWithoutScopes?\s*\(/',
    'unscoped model query' => '/newModelQuery\s*\(|fromQuery\s*\(|newBaseQueryBuilder\s*\(/',
    'query builder underneath' => '/->toBase\s*\(|->getQuery\s*\(/',
    'connection access' => '/getConnection\s*\(|resolveConnection\s*\(/',
    'DB alias' => '/(?<!\w)DB::/',
    'connection by name' => '/(?:resolve|make|app)\(\s*[\'"]db(?:\.\w+)?[\'"]|(?:\$app|app\(\s*\))\[\s*[\'"]db(?:\.\w+)?[\'"]|(?:->get|->offsetGet)\(\s*[\'"]db(?:\.\w+)?[\'"]/',
];

const SCANNED_DIRECTORIES = ['app', 'routes', 'resources/views'];

/**
 * @return list<string> relative paths of files outside Tenancy that match a bypass pattern, with the pattern's name
 */
function scopeBypassOffenders(string $root): array
{
    $offenders = [];

    foreach (SCANNED_DIRECTORIES as $directory) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());

            if (! str_ends_with($path, '.php') || str_contains($path, '/app/Modules/Tenancy/')) {
                continue;
            }

            $source = (string) file_get_contents($path);

            foreach (SCOPE_BYPASS as $name => $pattern) {
                if (preg_match($pattern, $source)) {
                    $offenders[] = substr($path, strlen(str_replace('\\', '/', $root)) + 1).' ('.$name.')';
                }
            }
        }
    }

    return $offenders;
}

it('bypasses the organization scope only inside the Tenancy module', function () {
    expect(scopeBypassOffenders(dirname(__DIR__, 2)))->toBe([]);
});
