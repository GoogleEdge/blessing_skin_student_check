<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use App\Models\Player;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentAccessMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('api/yggdrasil/*')) {
            return $next($request);
        }

        $user = $this->resolveUser($request);
        if ($user && !StudentAccess::isApproved($user)) {
            return response()->json([
                'error' => 'ForbiddenOperationException',
                'errorMessage' => trans(
                    'GoogleEdge\\StudentCheck::messages.student_verification_required'
                ),
            ], 403);
        }

        return $next($request);
    }

    private function resolveUser(Request $request): ?User
    {
        $path = trim($request->path(), '/');
        $prefix = 'api/yggdrasil/';
        if (strpos($path, $prefix) !== 0) {
            return null;
        }

        $endpoint = substr($path, strlen($prefix));

        if (in_array($endpoint, [
            'authserver/authenticate',
            'authserver/signout',
        ], true)) {
            return $this->userFromEmail($request->input('username'));
        }

        if (in_array($endpoint, [
            'authserver/refresh',
            'authserver/validate',
            'authserver/invalidate',
        ], true)) {
            return $this->userFromToken($request->input('accessToken'));
        }

        if ($endpoint === 'sessionserver/session/minecraft/join') {
            return $this->userFromUuid($request->input('selectedProfile'));
        }

        if ($endpoint === 'sessionserver/session/minecraft/hasJoined') {
            return $this->userFromPlayerName($request->input('username'));
        }

        $profilePrefix = 'sessionserver/session/minecraft/profile/';
        if (strpos($endpoint, $profilePrefix) === 0) {
            return $this->userFromUuid(substr($endpoint, strlen($profilePrefix)));
        }

        if ($endpoint === 'api/profiles/minecraft') {
            $names = $request->json()->all();
            if (is_array($names)) {
                foreach ($names as $name) {
                    $user = $this->userFromPlayerName($name);
                    if ($user) {
                        return $user;
                    }
                }
            }
        }

        return null;
    }

    private function userFromEmail($email): ?User
    {
        if (!is_string($email) || $email === '') {
            return null;
        }

        return User::where('email', $email)->first();
    }

    private function userFromToken($accessToken): ?User
    {
        if (!is_string($accessToken) || $accessToken === '') {
            return null;
        }

        $cached = Cache::get('TOKEN_'.$accessToken);
        if (!$cached) {
            return null;
        }

        $token = is_string($cached)
            ? @unserialize($cached, ['allowed_classes' => true])
            : $cached;

        if (!is_object($token) || !isset($token->owner)) {
            return null;
        }

        return $this->userFromEmail($token->owner);
    }

    private function userFromPlayerName($name): ?User
    {
        if (!is_string($name) || $name === '') {
            return null;
        }

        $player = Player::where('name', $name)->first();

        return $player ? $player->user : null;
    }

    private function userFromUuid($uuid): ?User
    {
        if (!is_string($uuid)) {
            return null;
        }

        $uuid = strtolower(str_replace('-', '', $uuid));
        if (preg_match('/^[0-9a-f]{32}$/', $uuid) !== 1 || !Schema::hasTable('uuid')) {
            return null;
        }

        $mapping = DB::table('uuid')->where('uuid', $uuid)->first();
        if (!$mapping || !isset($mapping->name)) {
            return null;
        }

        return $this->userFromPlayerName($mapping->name);
    }
}
