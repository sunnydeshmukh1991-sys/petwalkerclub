<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

class Notifier
{
    public static function notify(User $user, string $title, string $body, array $data = []): void
    {
        AppNotification::create(['user_id' => $user->id, 'title' => $title, 'body' => $body, 'data' => $data]);
        Fcm::send($user->fcm_token, $title, $body, $data);
    }

    /** @param iterable<User> $users */
    public static function many(iterable $users, string $title, string $body, array $data = []): void
    {
        foreach ($users as $u) self::notify($u, $title, $body, $data);
    }
}
