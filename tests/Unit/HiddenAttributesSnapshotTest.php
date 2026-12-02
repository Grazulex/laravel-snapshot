<?php

declare(strict_types=1);

use Grazulex\LaravelSnapshot\Snapshot;
use Grazulex\LaravelSnapshot\Storage\ArrayStorage;
use Grazulex\LaravelSnapshot\Traits\HasSnapshots;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HiddenSecretAccount extends Model
{
    use HasSnapshots;

    protected $table = 'hidden_secret_accounts';

    protected $guarded = [];

    protected $hidden = ['two_factor_secret', 'api_key'];

    protected $casts = ['api_key' => 'encrypted'];
}

class VisibleOnlyAccount extends HiddenSecretAccount
{
    protected $hidden = [];

    protected $visible = ['id', 'name'];
}

beforeEach(function () {
    config()->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    app()->forgetInstance('encrypter');
    ArrayStorage::clearAll();
    Snapshot::setStorage(new ArrayStorage());

    Schema::create('hidden_secret_accounts', function ($table) {
        $table->id();
        $table->string('name');
        $table->string('two_factor_secret');
        $table->text('api_key');
        $table->timestamps();
    });
});

function createHiddenSecretAccount(string $class = HiddenSecretAccount::class): Model
{
    return $class::create([
        'name' => 'Alice',
        'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
        'api_key' => 'sk_live_plaintext_value',
    ]);
}

it('keeps hidden attributes out of the original section', function () {
    $data = Snapshot::save(createHiddenSecretAccount(), 'hidden-original');

    expect($data['attributes'])->not->toHaveKeys(['two_factor_secret', 'api_key'])
        ->and($data['original'])->not->toHaveKeys(['two_factor_secret', 'api_key'])
        ->and($data['original']['name'])->toBe('Alice');

    $raw = (string) DB::table('snapshots')->where('label', 'hidden-original')->value('data');

    expect($raw)->not->toContain('JBSWY3DPEHPK3PXP')
        ->and($raw)->not->toContain('sk_live_plaintext_value');
});

it('applies the visible list to the original section', function () {
    $data = Snapshot::save(createHiddenSecretAccount(VisibleOnlyAccount::class), 'visible-original');

    expect(array_keys($data['original']))->toEqualCanonicalizing(['id', 'name'])
        ->and(array_keys($data['attributes']))->toEqualCanonicalizing(['id', 'name']);
});

it('still stores hidden attributes when include_hidden is enabled', function () {
    config()->set('snapshot.serialization.include_hidden', true);

    $data = Snapshot::save(createHiddenSecretAccount(), 'include-hidden');

    expect($data['attributes']['two_factor_secret'])->toBe('JBSWY3DPEHPK3PXP')
        ->and($data['original']['two_factor_secret'])->toBe('JBSWY3DPEHPK3PXP')
        ->and($data['original']['api_key'])->toBe('sk_live_plaintext_value');
});

it('leaves hidden attributes untouched when restoring a snapshot', function () {
    $account = createHiddenSecretAccount();
    $account->snapshot('before');

    $account->update(['name' => 'Bob', 'two_factor_secret' => 'NEWSECRET']);

    expect($account->restoreFromSnapshot('before'))->toBeTrue();

    $fresh = $account->fresh();

    expect($fresh->name)->toBe('Alice')
        ->and($fresh->two_factor_secret)->toBe('NEWSECRET')
        ->and($fresh->api_key)->toBe('sk_live_plaintext_value');
});
