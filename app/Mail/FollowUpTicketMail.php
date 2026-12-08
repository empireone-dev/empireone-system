<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FollowUpTicketMail extends Mailable
{
    use Queueable, SerializesModels;

    public $ticket;

    /**
     * Create a new message instance.
     */
    public function __construct($ticket)
    {
        $this->ticket = $ticket;
    }

    /**
     * Build the message.
     */
    public function build()
    {
        return $this->subject('Follow-Up Ticket '.$this->ticket['ticket_id'].' - Please Acknowledge')
            ->view('emails.follow_up_ticket')
            ->with([
                'ticket' => $this->ticket,
            ]);
    }
}
