<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('admin-orders', function (User $user): bool {
    return $user->hasRole('admin');
});
