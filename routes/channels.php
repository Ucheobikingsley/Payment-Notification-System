<?php

use Illuminate\Support\Facades\Broadcast;

// Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
//     return (int) $user->id === (int) $id;
// });

// User channel for payment notifications
Broadcast::channel('user.{userId}', function ($user, $userId) {

    if ($user->is_admin) {
        return true;
    }
       // Users can only access their own channel
    return (int) $user->id === (int) $userId;
});

// Payments channel - accessible by all authenticated users
Broadcast::channel('payments', function ($user) {
    // Any authenticated user can access the payments channel
    return true;
});
