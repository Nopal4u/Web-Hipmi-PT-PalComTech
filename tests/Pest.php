<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Baca isi file .xlsx (arsip zip) tanpa bergantung pada ekstensi zip PHP.
 *
 * @return array<string, string>
 */
function xlsxEntries(string $binary): array
{
    $entries = [];
    $offset = 0;

    while (substr($binary, $offset, 4) === "PK\x03\x04") {
        $header = unpack(
            'vversion/vflags/vmethod/vtime/vdate/Vcrc/Vcompressed/Vuncompressed/vnameLen/vextraLen',
            substr($binary, $offset + 4, 26)
        );

        $name = substr($binary, $offset + 30, $header['nameLen']);
        $dataOffset = $offset + 30 + $header['nameLen'] + $header['extraLen'];
        $data = substr($binary, $dataOffset, $header['compressed']);

        if ($header['method'] === 8) {
            $data = gzinflate($data);
        }

        $entries[$name] = $data;
        $offset = $dataOffset + $header['compressed'];
    }

    return $entries;
}

/** @return array<string, string> */
function xlsxFromResponse($response): array
{
    ob_start();
    $response->sendContent();
    $binary = ob_get_clean();

    return xlsxEntries($binary);
}
