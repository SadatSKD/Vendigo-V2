<?php

use Illuminate\Support\Facades\Broadcast;

/*
| Channel authorisation (SKELETON section 13). Public channels (`machines`) need none.
| A private channel is only joinable by the people who may see its data.
*/

// Each user's own channel: notifications, application updates.
Broadcast::channel('App.Models.User.{id}', fn ($user, $id) => (string) $user->id === (string) $id);

// A company's channel: its distributor owner and its operators.
Broadcast::channel('distributor.{id}', fn ($user, $id) => $user->companyId() !== null && $user->companyId() === (int) $id);

// An operator's own channel.
Broadcast::channel('operator.{id}', fn ($user, $id) => $user->isOperator() && $user->id === (int) $id);

// Vendigo staff.
Broadcast::channel('admin', fn ($user) => $user->isAdmin());
