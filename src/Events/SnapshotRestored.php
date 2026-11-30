<?php

declare(strict_types=1);

namespace Grazulex\LaravelSnapshot\Events;

use Illuminate\Database\Eloquent\Model;

/**
 * Dispatched after a model has been restored from a snapshot and saved.
 *
 * Not dispatched for dry runs. For restoreAsNew(), $model is the new copy.
 */
class SnapshotRestored
{
    /**
     * @param  Model  $model  Restored model instance
     * @param  mixed  $snapshotId  ID of the source snapshot
     * @param  array<string, mixed>  $report  Restore report (see getLastSnapshotRestoreReport())
     */
    public function __construct(
        public readonly Model $model,
        public readonly mixed $snapshotId,
        public readonly array $report = [],
    ) {}
}
