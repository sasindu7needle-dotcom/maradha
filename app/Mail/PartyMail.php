<?php

namespace App\Mail;

use App\Enums\Party;
use App\Services\EventDetails;
use Illuminate\Mail\Mailable;

/** An email about one party. It is written by the queue, which has no page to take the party from. */
abstract class PartyMail extends Mailable
{
    abstract protected function party(): Party;

    public function send($mailer)
    {
        return app(EventDetails::class)->during($this->party(), fn () => parent::send($mailer));
    }

    public function render()
    {
        return app(EventDetails::class)->during($this->party(), fn () => parent::render());
    }
}
