<?php

namespace App\Listeners;

use App\Events\InvitationCreated;
use App\Services\InvitationNotifier;
// use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

//implements ShouldQueue

class SendInvitationNotifications 
{
    use InteractsWithQueue;

    protected InvitationNotifier $notifier;

    public function __construct(InvitationNotifier $notifier)
    {
        $this->notifier = $notifier;
    }

    /**
     * Handle the event.
     */
    public function handle(InvitationCreated $event): void
    {
        $inv = $event->invitation;

        // Sample: send email if present
        if ($inv->email) {
            $this->notifier->sendEmail($inv->email, "You're invited to " . config('app.name'), [
                'name' => $inv->invitee_name,
                'link' => route('registration.create', $inv->token),
                'message' => $inv->message,
            ]);
        }

        // Sample: send SMS
        $this->notifier->sendSms($inv->mobile, "You're invited. Register: " . route('registration.create', $inv->token));

        // Sample: send WhatsApp
        $this->notifier->sendWhatsApp($inv->mobile, "Invitation: " . route('registration.create', $inv->token));
    }
}
