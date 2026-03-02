<?php

namespace App\Listeners;

use App\Events\RegistrationCreated;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendRegistrationNotifications implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     */
    public function handle(RegistrationCreated $event): void
    {
        // Notifications on registration creation are disabled.
    }
}
