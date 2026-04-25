<?php

namespace App\Contracts;

use App\Models\User;

interface PublishesTemporaryPasswordResetMessages
{
    public function publish(User $user, string $temporaryPassword): void;
}
