<?php

namespace App\Services;

use App\Models\Note;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\TicketPushNotification;
use Illuminate\Support\Facades\Log;

class TicketPushService
{
    public static function newTicket(Ticket $ticket): void
    {
        $users = User::query()
            ->where('department', $ticket->department)
            ->where(fn($q) => $q->where('site_id', $ticket->site_id)
                ->orWhere(fn($q) => $q->whereNull('site_id')->where('location', $ticket->location)))
            ->where('id', '!=', $ticket->user_id);

        $details = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('/<[^>]+>/', ' ', (string) $ticket->details)), ENT_QUOTES | ENT_HTML5)));

        self::send(
            $users,
            $ticket,
            'New ' . ($ticket->isUrgent ?: 'Ticket'),
            ($ticket->site->name ?? $ticket->location) . ' | ' . $ticket->ticket_id . ': ' . str($details)->limit(100),
            'ticket-'
        );
    }

    public static function newMessage(Note $note): void
    {
        $ticket = $note->ticket;
        if (!$ticket) {
            return;
        }

        $users = User::query()
            ->where('location', $ticket->location)
            ->where('id', '!=', $note->user_id)
            ->whereIn('department', array_filter([$ticket->department, optional($ticket->user)->department]));

        self::send($users, $ticket, 'New Message', 'You have a new message from ' . $ticket->ticket_id, 'message-');
    }

    private static function send($usersQuery, Ticket $ticket, string $title, string $body, string $tagPrefix): void
    {
        try {
            $usersQuery->whereHas('pushSubscriptions')->get()->each(
                fn(User $user) => $user->notify(new TicketPushNotification(
                    $title,
                    $body,
                    self::urlFor($user, $ticket),
                    $tagPrefix . $ticket->ticket_id,
                ))
            );
        } catch (\Throwable $e) {
            Log::warning('Web push failed: ' . $e->getMessage());
        }
    }

    private static function urlFor(User $user, Ticket $ticket): string
    {
        if ($user->account_type == '1') {
            $slug = str_replace(' ', '_', strtolower($ticket->location));
            return "/administrator/ticketing/{$slug}/{$ticket->ticket_id}/details";
        }

        return "/users/ticketing/internal_request/{$ticket->ticket_id}/details";
    }
}
