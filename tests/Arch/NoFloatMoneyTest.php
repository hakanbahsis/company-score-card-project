<?php

/*
| Money is an integer number of kuruş in every layer: no float in code, no float or decimal column
| (docs/conventions.md, Data rules; spec 0002 R-10, AC-5; review round 1, L-2: views too, and the
| ways a view would turn kuruş into a float — number_format, dividing an amount).
*/
const FLOAT_IN_CODE = '/\bfloat\b|\bdouble\b|floatval\s*\(|(?<![\w>:])round\s*\(|number_format\s*\(|amount\b[^;\n]*?\s\/\s/i';
const FLOAT_COLUMN = '/->(?:float|double|decimal|unsignedDecimal)\s*\(/';

/**
 * @return list<string>
 */
function filesMatching(string $root, string $directory, string $pattern): array
{
    $found = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        $path = str_replace('\\', '/', $file->getPathname());

        if (str_ends_with($path, '.php') && preg_match($pattern, (string) file_get_contents($path))) {
            $found[] = substr($path, strlen(str_replace('\\', '/', $root)) + 1);
        }
    }

    return $found;
}

it('has no float in application code or views', function (string $directory) {
    expect(filesMatching(dirname(__DIR__, 2), $directory, FLOAT_IN_CODE))->toBe([]);
})->with(['app', 'resources/views']);

it('has no float or decimal column in migrations', function () {
    expect(filesMatching(dirname(__DIR__, 2), 'database/migrations', FLOAT_COLUMN))->toBe([]);
});
