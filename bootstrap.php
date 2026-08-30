<?php

declare(strict_types=1);

use App\Events\RenderingHeader;
use App\Services\Hook;
use App\Services\Plugin;
use Blessing\Filter;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\View;

return function (Filter $filter, Plugin $plugin, Dispatcher $events): void {
    GoogleEdge\StudentCheck\StudentVerification::ensureTable();

    GoogleEdge\StudentCheck\StudentAccess::register($filter);
    Hook::pushMiddleware(GoogleEdge\StudentCheck\StudentAccessMiddleware::class);

    Hook::addScriptFileToPage(
        $plugin->assets('register.js'),
        ['auth/register']
    );

    $filter->add('can_register', GoogleEdge\StudentCheck\RegistrationFilter::class);

    $filter->add('grid:user.index', function (array $grid): array {
        $grid['widgets'][0][0][] = 'GoogleEdge\\StudentCheck::verification';

        return $grid;
    });

    View::composer('GoogleEdge\\StudentCheck::verification', function ($view): void {
        $verification = GoogleEdge\StudentCheck\StudentVerification::where(
            'user_id',
            auth()->id()
        )->first();

        $view->with('verification', $verification)
            ->with('values', [
                'real_name' => old('real_name', optional($verification)->real_name ?? ''),
                'class_code' => old('class_code', optional($verification)->class_code ?? ''),
                'seat_number' => old('seat_number', optional($verification)->seat_number ?? ''),
            ])
            ->with('error_message', session()->pull('student_check_error'))
            ->with('notice_message', session()->pull('student_check_notice'));
    });

    $events->listen('auth.registration.completed', function ($user): void {
        $result = GoogleEdge\StudentCheck\StudentIdentity::validate([
            'real_name' => request()->input('real_name'),
            'class_code' => request()->input('class_code'),
            'seat_number' => request()->input('seat_number'),
        ]);

        if ($result['error'] !== null) {
            throw new \RuntimeException('Student identity data failed validation after registration.');
        }

        GoogleEdge\StudentCheck\StudentVerification::submitPending(
            $user->uid,
            $result['data']
        );
    });

    $events->listen('user.deleted', function ($user): void {
        GoogleEdge\StudentCheck\StudentVerification::where(
            'user_id',
            $user->uid
        )->delete();
    });

    Hook::addRoute(function (): void {
        Route::namespace('GoogleEdge\\StudentCheck')
            ->middleware(['web', 'auth'])
            ->group(function (): void {
                Route::post(
                    'student-check/submit',
                    'VerificationController@submit'
                )->name('student-check.submit');
            });

        Route::namespace('GoogleEdge\\StudentCheck')
            ->middleware(['web', 'auth', 'role:admin'])
            ->prefix('admin/student-check')
            ->group(function (): void {
                Route::get('', 'VerificationController@index')
                    ->name('student-check.admin');
                Route::post(
                    '{verification}/approve',
                    'VerificationController@approve'
                )->name('student-check.approve');
                Route::post(
                    '{verification}/reject',
                    'VerificationController@reject'
                )->name('student-check.reject');
            });
    });

    Hook::addMenuItem('admin', 2, [
        'title' => 'GoogleEdge\\StudentCheck::admin.menu',
        'link' => 'admin/student-check',
        'icon' => 'fa-user-check',
    ]);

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
