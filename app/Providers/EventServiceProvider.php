<?php

namespace App\Providers;

use App\Events\InvitationCreated;
use App\Listeners\SendInvitationNotifications;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event to listener mappings for the application.
     *
     * @var array
     */
    protected $listen = [
        InvitationCreated::class => [
            SendInvitationNotifications::class,
        ],
        \App\Events\RegistrationCreated::class => [
            \App\Listeners\SendRegistrationNotifications::class,
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        parent::boot();
    }
}
