<?php

namespace App\Livewire\Actions;

use App\Events\ActivityOccurred;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class Logout
{
    /**
     * Log the current user out of the application.
     */
    public function __invoke(): void
    {
        $user = Auth::user();

        Auth::guard('web')->logout();

        Session::invalidate();
        Session::regenerateToken();

        if ($user instanceof User) {
            event(new ActivityOccurred(
                eventName: 'auth.web_logout',
                category: 'auth',
                description: 'Logout web berhasil.',
                actor: $user,
                subject: $user,
                context: [
                    'guard' => 'web',
                ],
            ));
        }
    }
}
