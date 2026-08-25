<?php

use App\Models\Judge;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('event.{eventId}', function ($user, int $eventId) {
    if ($user instanceof User) {
        return [
            'id' => 'admin-'.$user->id,
            'name' => $user->name,
            'role' => 'admin',
        ];
    }

    if ($user instanceof Judge && $user->event_id === $eventId && $user->status === 'active') {
        return [
            'id' => 'judge-'.$user->id,
            'name' => $user->name,
            'role' => 'judge',
        ];
    }

    return false;
}, ['guards' => ['web', 'judge']]);
