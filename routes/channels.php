<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

// Who may listen to a private channel. The browser asks POST /broadcasting/auth first.
// Bell: only the owner of the id.
Broadcast::channel('App.Models.User.{id}', fn (User $user, int $id) => $user->id === $id);
