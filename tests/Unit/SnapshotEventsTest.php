<?php

declare(strict_types=1);

use Grazulex\LaravelSnapshot\Events\SnapshotCreated;
use Grazulex\LaravelSnapshot\Events\SnapshotDeleted;
use Grazulex\LaravelSnapshot\Events\SnapshotRestored;
use Grazulex\LaravelSnapshot\Models\ModelSnapshot;
use Grazulex\LaravelSnapshot\Snapshot;
use Grazulex\LaravelSnapshot\Storage\ArrayStorage;
use Grazulex\LaravelSnapshot\Traits\HasSnapshots;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Tests\TestModels\TestUser;

class SnapshotEventsItem extends Model
{
    use HasSnapshots;

    protected $table = 'snapshot_events_items';

    protected $fillable = ['name'];
}

beforeEach(function () {
    if (! Schema::hasTable('snapshot_events_items')) {
        Schema::create('snapshot_events_items', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    ArrayStorage::clearAll();
    Snapshot::setStorage(new ArrayStorage());
    Snapshot::flushSerializationHooks();
});

afterEach(function () {
    Snapshot::flushSerializationHooks();
});

it('dispatches SnapshotCreated for a manual snapshot of a model', function () {
    Event::fake([SnapshotCreated::class]);

    $user = TestUser::factory()->create();
    Snapshot::save($user, 'manual-label');

    Event::assertDispatched(SnapshotCreated::class, function (SnapshotCreated $event) use ($user): bool {
        return $event->label === 'manual-label'
            && $event->modelType === TestUser::class
            && $event->modelId === $user->getKey()
            && $event->eventType === 'manual'
            && $event->data['label'] === 'manual-label';
    });
});

it('dispatches SnapshotCreated for automatic and scheduled snapshots', function () {
    Event::fake([SnapshotCreated::class]);

    $user = TestUser::factory()->create();
    Snapshot::auto($user, 'updated');
    Snapshot::scheduled($user, 'nightly');

    Event::assertDispatched(SnapshotCreated::class, fn (SnapshotCreated $event): bool => $event->eventType === 'updated');
    Event::assertDispatched(SnapshotCreated::class, fn (SnapshotCreated $event): bool => $event->eventType === 'scheduled' && $event->label === 'nightly');
    Event::assertDispatchedTimes(SnapshotCreated::class, 2);
});

it('dispatches SnapshotCreated without a model id for non-model values', function () {
    Event::fake([SnapshotCreated::class]);

    Snapshot::save(['foo' => 'bar'], 'array-label');

    Event::assertDispatched(SnapshotCreated::class, function (SnapshotCreated $event): bool {
        return $event->label === 'array-label'
            && $event->modelType === 'array'
            && $event->modelId === null;
    });
});

it('dispatches SnapshotDeleted when a snapshot is deleted', function () {
    Event::fake([SnapshotDeleted::class]);

    Snapshot::save(['foo' => 'bar'], 'to-delete');

    expect(Snapshot::delete('to-delete'))->toBeTrue();

    Event::assertDispatched(SnapshotDeleted::class, fn (SnapshotDeleted $event): bool => $event->label === 'to-delete');
});

it('does not dispatch SnapshotDeleted when nothing was deleted', function () {
    Event::fake([SnapshotDeleted::class]);

    expect(Snapshot::delete('missing'))->toBeFalse();

    Event::assertNotDispatched(SnapshotDeleted::class);
});

it('dispatches SnapshotRestored after restoreFromSnapshot', function () {
    $item = SnapshotEventsItem::create(['name' => 'Original']);
    $item->snapshot('before');
    $item->update(['name' => 'Changed']);

    Event::fake([SnapshotRestored::class]);

    expect($item->restoreFromSnapshot('before'))->toBeTrue();

    $snapshotId = ModelSnapshot::where('label', 'before')->value('id');

    Event::assertDispatched(SnapshotRestored::class, function (SnapshotRestored $event) use ($item, $snapshotId): bool {
        return $event->model === $item
            && $event->snapshotId === $snapshotId
            && $event->report['mode'] === 'update';
    });
});

it('does not dispatch SnapshotRestored for a dry run', function () {
    $item = SnapshotEventsItem::create(['name' => 'Original']);
    $item->snapshot('before');

    Event::fake([SnapshotRestored::class]);

    $item->restoreFromSnapshot('before', ['dry_run' => true]);
    $item->restoreAsNew('before', ['dry_run' => true]);

    Event::assertNotDispatched(SnapshotRestored::class);
});

it('dispatches SnapshotRestored with the copy after restoreAsNew', function () {
    $item = SnapshotEventsItem::create(['name' => 'Original']);
    $item->snapshot('before');

    Event::fake([SnapshotRestored::class]);

    $copy = $item->restoreAsNew('before');

    Event::assertDispatched(SnapshotRestored::class, function (SnapshotRestored $event) use ($copy): bool {
        return $event->model === $copy && $event->report['mode'] === 'copy';
    });
});

it('applies afterSerialization hooks to the stored data', function () {
    Snapshot::afterSerialization(function ($model, array $data): array {
        $data['metadata']['snapshot_version'] = '2.0';

        return $data;
    });

    $user = TestUser::factory()->create();
    Snapshot::save($user, 'with-metadata');

    expect(Snapshot::load('with-metadata')['metadata'])->toBe(['snapshot_version' => '2.0'])
        ->and(ModelSnapshot::where('label', 'with-metadata')->first()->data['metadata'])->toBe(['snapshot_version' => '2.0']);
});

it('ignores a non-array return value of an afterSerialization hook', function () {
    Snapshot::afterSerialization(fn ($model, array $data) => null);

    $data = Snapshot::serializeModel(['foo' => 'bar']);

    expect($data['data'])->toBe(['foo' => 'bar']);
});

it('applies beforeSerialization hooks and keeps the value when they return null', function () {
    Snapshot::beforeSerialization(fn ($model) => null);
    Snapshot::beforeSerialization(function ($model) {
        if ($model instanceof TestUser) {
            return (clone $model)->forceFill(['name' => 'Prepared']);
        }

        return $model;
    });

    $user = TestUser::factory()->create(['name' => 'Real']);
    $data = Snapshot::serializeModel($user);

    expect($data['attributes']['name'])->toBe('Prepared')
        ->and($user->name)->toBe('Real');
});

it('runs hooks in registration order and passes the prepared value to afterSerialization', function () {
    Snapshot::beforeSerialization(fn ($value) => ['step' => 'before']);
    Snapshot::afterSerialization(function ($value, array $data): array {
        $data['seen'] = $value;

        return $data;
    });
    Snapshot::afterSerialization(function ($value, array $data): array {
        $data['order'] = isset($data['seen']) ? 'second' : 'first';

        return $data;
    });

    $data = Snapshot::serializeModel(['step' => 'original']);

    expect($data['data'])->toBe(['step' => 'before'])
        ->and($data['seen'])->toBe(['step' => 'before'])
        ->and($data['order'])->toBe('second');
});

it('removes hooks with flushSerializationHooks', function () {
    Snapshot::afterSerialization(function ($model, array $data): array {
        $data['extra'] = true;

        return $data;
    });

    Snapshot::flushSerializationHooks();

    expect(Snapshot::serializeModel(['foo' => 'bar']))->not->toHaveKey('extra');
});
