<?php

declare(strict_types=1);

use Grazulex\LaravelSnapshot\Storage\FileStorage;

beforeEach(function () {
    $this->snapshotRoot = sys_get_temp_dir().'/snapshot-label-'.bin2hex(random_bytes(4));
    mkdir($this->snapshotRoot.'/app/storage/snapshots', 0777, true);
    mkdir($this->snapshotRoot.'/app/public', 0777, true);
    config()->set('snapshot.drivers.file.path', $this->snapshotRoot.'/app/storage/snapshots');
});

afterEach(function () {
    exec('rm -rf '.escapeshellarg($this->snapshotRoot));
});

it('refuses to save a label that leaves the storage directory', function (string $label) {
    expect(fn () => (new FileStorage())->save($label, ['x' => 1]))
        ->toThrow(InvalidArgumentException::class);

    expect(file_exists($this->snapshotRoot.'/app/public/leak.json'))->toBeFalse();
})->with([
    '../../public/leak',
    '..\\..\\public\\leak',
    "leak\0",
    '..',
    '.',
    '',
]);

it('does not read a file outside the storage directory', function () {
    file_put_contents($this->snapshotRoot.'/app/secret.json', '{"password":"hunter2"}');

    expect((new FileStorage())->load('../../secret'))->toBeNull();
});

it('does not delete a file outside the storage directory', function () {
    file_put_contents($this->snapshotRoot.'/app/composer.json', '{}');

    expect((new FileStorage())->delete('../../composer'))->toBeFalse()
        ->and(file_exists($this->snapshotRoot.'/app/composer.json'))->toBeTrue();
});

it('still accepts labels with spaces, dots and dashes', function () {
    $storage = new FileStorage();

    $storage->save('Version 1.0 - before discount', ['x' => 1]);

    expect($storage->load('Version 1.0 - before discount'))->toBe(['x' => 1])
        ->and(file_exists($this->snapshotRoot.'/app/storage/snapshots/Version 1.0 - before discount.json'))->toBeTrue()
        ->and($storage->delete('Version 1.0 - before discount'))->toBeTrue();
});
