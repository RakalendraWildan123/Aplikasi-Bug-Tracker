<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('team-chat', function ($user) {
    if (! $user || ! $user->is_active) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
        'role' => $user->role,
        'role_title' => $user->role_title,
        'avatar' => $user->avatar,
        'avatar_bg' => $user->avatar_bg,
        'foto_profil_url' => $user->foto_profil_url,
    ];
});

Broadcast::channel('ticket-comments.{type}.{id}', function ($user, string $type, int $id) {
    if (! $user || ! $user->is_active) {
        return false;
    }

    return in_array($type, ['Task', 'Bug'], true) && $id > 0;
});

Broadcast::channel('kanban-board', function ($user) {
    return (bool) ($user && $user->is_active);
});
