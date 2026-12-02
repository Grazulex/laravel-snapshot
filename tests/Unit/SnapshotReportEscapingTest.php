<?php

declare(strict_types=1);

use Grazulex\LaravelSnapshot\Snapshot;
use Grazulex\LaravelSnapshot\Storage\ArrayStorage;
use Tests\TestModels\TestUser;

beforeEach(function () {
    ArrayStorage::clearAll();
    Snapshot::setStorage(new ArrayStorage());
});

it('escapes the snapshot label in the HTML report', function () {
    $user = TestUser::create(['name' => 'Eve', 'email' => 'eve@example.test', 'password' => 'x']);
    $user->snapshot('<img src=x onerror=alert(1)> & "quoted"');

    $html = $user->getHistoryReport('html');

    expect($html)->not->toContain('<img src=x')
        ->and($html)->toContain('&lt;img src=x onerror=alert(1)&gt; &amp; &quot;quoted&quot;');
});

it('escapes the event type in the HTML report', function () {
    $user = TestUser::create(['name' => 'Eve', 'email' => 'eve@example.test', 'password' => 'x']);
    Snapshot::auto($user, "x' onmouseover='alert(1)");

    $html = $user->getHistoryReport('html');

    expect($html)->not->toContain("x' onmouseover='alert(1)")
        ->and($html)->toContain('x&#039; onmouseover=&#039;alert(1)');
});

it('keeps a plain label readable in the HTML report', function () {
    $user = TestUser::create(['name' => 'Eve', 'email' => 'eve@example.test', 'password' => 'x']);
    $user->snapshot('before-discount');

    expect($user->getHistoryReport('html'))->toContain('before-discount')
        ->toContain('Tests\TestModels\TestUser');
});
