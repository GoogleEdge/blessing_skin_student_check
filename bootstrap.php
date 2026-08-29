<?php

declare(strict_types=1);

use App\Events\RenderingHeader;
use App\Services\Hook;
use App\Services\Plugin;
use Blessing\Filter;
use Illuminate\Contracts\Events\Dispatcher;

return function (Filter $filter, Plugin $plugin, Dispatcher $events): void {
    Hook::addScriptFileToPage(
        $plugin->assets('register.js'),
        ['auth/register']
    );

    $filter->add('can_register', GoogleEdge\StudentCheck\RegistrationFilter::class);

    $events->listen(RenderingHeader::class, function (RenderingHeader $event): void {
        if (!request()->is('auth/register')) {
            return;
        }

        $config = json_encode([
            'qq_group' => (string) option('student_check_qq_group', ''),
        ], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $event->addContent(
            '<script type="application/json" id="student-check-config">'.
            ($config ?: '{}').
            '</script>'
        );
    });
};
