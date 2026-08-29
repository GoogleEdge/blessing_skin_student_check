<?php

declare(strict_types=1);

use App\Events\PluginWasEnabled;
use GoogleEdge\StudentCheck\StudentVerification;

return [
    PluginWasEnabled::class => function (): void {
        StudentVerification::ensureTable();
    },
];
