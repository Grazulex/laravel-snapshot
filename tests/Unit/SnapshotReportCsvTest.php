<?php

declare(strict_types=1);

use Grazulex\LaravelSnapshot\Snapshot;
use Grazulex\LaravelSnapshot\Storage\ArrayStorage;
use Tests\TestModels\TestUser;

beforeEach(function () {
    ArrayStorage::clearAll();
    Snapshot::setStorage(new ArrayStorage());
});

function csvReportRows(TestUser $user): array
{
    $lines = array_values(array_filter(explode("\n", $user->getHistoryReport('csv'))));

    return array_map(fn (string $line): array => str_getcsv($line, ',', '"', ''), $lines);
}

it('quotes labels containing double quotes and commas in the CSV report', function () {
    $user = TestUser::create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'x']);
    $user->snapshot('say "hi", then leave');

    $rows = csvReportRows($user);

    expect($rows[0])->toBe(['Label', 'Event Type', 'Created At'])
        ->and($rows[1])->toHaveCount(3)
        ->and($rows[1][0])->toBe('say "hi", then leave')
        ->and($rows[1][1])->toBe('manual');
});

it('neutralises labels a spreadsheet would read as a formula', function (string $label) {
    $user = TestUser::create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'x']);
    $user->snapshot($label);

    expect(csvReportRows($user)[1][0])->toBe("'".$label);
})->with([
    '=HYPERLINK("https://example.com","x")',
    '+1+1',
    '-1+1',
    '@SUM(A1)',
]);

it('keeps plain labels unchanged in the CSV report', function () {
    $user = TestUser::create(['name' => 'Ann', 'email' => 'ann@example.test', 'password' => 'x']);
    $user->snapshot('before-discount');

    expect(csvReportRows($user)[1][0])->toBe('before-discount');
});
