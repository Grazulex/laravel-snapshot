<?php

declare(strict_types=1);

namespace Grazulex\LaravelSnapshot\Events;

/**
 * Dispatched after Snapshot::delete() has removed a snapshot.
 */
class SnapshotDeleted
{
    /**
     * @param  string  $label  Label of the deleted snapshot
     */
    public function __construct(
        public readonly string $label,
    ) {}
}
