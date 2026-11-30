<?php

declare(strict_types=1);

namespace Grazulex\LaravelSnapshot\Events;

/**
 * Dispatched after a snapshot has been saved (manual, automatic or scheduled).
 */
class SnapshotCreated
{
    /**
     * @param  string  $label  Snapshot label
     * @param  string  $modelType  Class of the snapshotted model (or the serialized type for non-model values)
     * @param  mixed  $modelId  Primary key of the model, null when the value is not an Eloquent model
     * @param  string  $eventType  What triggered the snapshot: 'manual', 'scheduled', 'created', 'updated', 'deleted', ...
     * @param  array<string, mixed>  $data  Serialized snapshot data as stored
     */
    public function __construct(
        public readonly string $label,
        public readonly string $modelType,
        public readonly mixed $modelId,
        public readonly string $eventType,
        public readonly array $data = [],
    ) {}
}
