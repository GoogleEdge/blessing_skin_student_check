<?php

declare(strict_types=1);

use App\Events\PluginWasEnabled;
use GoogleEdge\StudentCheck\StudentVerification;

// PluginManager may execute this file before registering the plugin's PSR-4 loader
// when the plugin is enabled for the first time.
require_once __DIR__.'/src/StudentIdentity.php';
require_once __DIR__.'/src/StudentVerification.php';

return [
    PluginWasEnabled::class => function (): void {
        StudentVerification::ensureTable();
    },
];
