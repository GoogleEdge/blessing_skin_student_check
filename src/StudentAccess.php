<?php

declare(strict_types=1);

namespace GoogleEdge\StudentCheck;

use Auth;
use Blessing\Filter;
use Blessing\Rejection;

class StudentAccess
{
    private const FILTERS = [
        'can_add_player',
        'can_delete_player',
        'can_rename_player',
        'can_set_texture',
        'can_clear_texture',
        'can_upload_texture',
        'can_delete_texture',
        'can_update_texture_name',
        'can_update_texture_type',
        'can_update_texture_privacy',
        'can_add_closet_item',
        'can_rename_closet_item',
        'can_remove_closet_item',
        'user_can_update_avatar',
    ];

    public static function register(Filter $filter): void
    {
        foreach (self::FILTERS as $name) {
            $filter->add($name, self::class);
        }
    }

    /**
     * Keep earlier rejections and reject resource operations for unapproved users.
     *
     * @param mixed $can the value returned by earlier filters
     *
     * @return mixed
     */
    public function filter($can)
    {
        if ($can instanceof Rejection) {
            return $can;
        }

        $user = Auth::user();
        if (!$user || self::isApproved($user)) {
            return $can;
        }

        return new Rejection(
            trans('GoogleEdge\\StudentCheck::messages.student_verification_required')
        );
    }

    public static function isApproved($user): bool
    {
        if (!$user || !isset($user->uid)) {
            return false;
        }

        return StudentVerification::where('user_id', (int) $user->uid)
            ->where('status', StudentVerification::STATUS_APPROVED)
            ->exists();
    }
}
