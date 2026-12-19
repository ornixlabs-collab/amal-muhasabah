<?php

/**
 * @return list<string> dotted keys of a nested translation array
 */
function translationKeys(array $lines, string $prefix = ''): array
{
    $keys = [];

    foreach ($lines as $key => $value) {
        $path = $prefix === '' ? (string) $key : "{$prefix}.{$key}";
        $isList = is_array($value) && array_is_list($value);
        $keys = [...$keys, ...(is_array($value) && ! $isList ? translationKeys($value, $path) : [$path])];
    }

    sort($keys);

    return $keys;
}

dataset('lang files', fn (): array => array_map(
    fn (string $path): string => basename($path, '.php'),
    glob(__DIR__.'/../../lang/bn/*.php'),
));

it('has every bengali key in english and nothing extra', function (string $file) {
    $bn = require __DIR__."/../../lang/bn/{$file}.php";
    $enPath = __DIR__."/../../lang/en/{$file}.php";

    expect($enPath)->toBeFile();

    expect(translationKeys(require $enPath))->toBe(translationKeys($bn));
})->with('lang files');

it('keeps the weekday lists at seven days in both languages', function () {
    foreach (['bn', 'en'] as $locale) {
        expect((require __DIR__."/../../lang/{$locale}/amal.php")['weekdays'])->toHaveCount(7);
    }
});
