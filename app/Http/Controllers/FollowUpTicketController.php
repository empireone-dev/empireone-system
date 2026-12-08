<?php

namespace App\Http\Controllers;

use App\Mail\FollowUpTicketMail;
use App\Models\Activity;
use App\Models\FollowUpTicket;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class FollowUpTicketController extends Controller
{
    private const IT_DEPARTMENT = 'IT Department';

    private const STATUS_PENDING = 'Pending Acknowledgement';

    private const STATUS_CLOSED = 'Closed';

    private const DATE_FORMAT = 'F j, Y g:i A';

    public function requestors(Request $request): JsonResponse
    {
        abort_unless($request->user()->department === self::IT_DEPARTMENT, 403);
        $name = $request->validate(['name' => ['required', 'string', 'min:2', 'max:255']])['name'];

        // Match name-part prefixes in order, including first/last names separated by a middle name.
        $words = preg_split('/\s+/u', strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']));
        $prefix = implode('% ', $words).'%';
        $matches = User::query()
            ->whereRaw("name LIKE ? ESCAPE '!'", [$prefix])
            ->orWhereRaw("name LIKE ? ESCAPE '!'", ['% '.$prefix])
            ->orderByRaw('CASE WHEN LOWER(name) = LOWER(?) THEN 0 ELSE 1 END', [$name])
            ->orderBy('name')->orderBy('id')
            ->limit(15)->get(['id', 'name']);

        return response()->json($matches);
    }

    public function index(Request $request): JsonResponse
    {
        $tickets = $this->visibleTo($request->user())
            ->with(['requestor:id,name', 'creator:id,name', 'assignee:id,name', 'site:id,name'])
            ->orderByDesc('id')
            ->paginate(10, [
                'id', 'ticket_id', 'requestor_id', 'created_by', 'assigned_to', 'site_id', 'department',
                'isUrgent', 'status', 'acknowledged_at', 'follow_up_reason', 'created_at',
            ]);

        return response()->json($tickets);
    }

    public function show(Request $request, string $ticket_id): JsonResponse
    {
        $ticket = $this->visibleTo($request->user())
            ->where('ticket_id', $ticket_id)
            ->with([
                'requestor:id,name', 'creator:id,name', 'assignee:id,name', 'site:id,name',
                'category:id,name,department',
            ])
            ->firstOrFail();

        $disk = Storage::disk('s3');
        $attachments = collect($ticket->attachments)->map(fn (string $path) => [
            'name' => basename($path),
            'url' => $disk->temporaryUrl($path, now()->addMinutes(15)),
        ])->all();

        return response()->json([...$ticket->toArray(), 'attachments' => $attachments]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->department === self::IT_DEPARTMENT, 403, 'Only IT staff can create follow-up tickets.');

        $department = $request->input('department');
        $data = $request->validate([
            'requestor_id' => ['required', 'integer', 'exists:users,id'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')
                ->where(fn ($query) => $query->where('department', is_string($department) ? $department : null))],
            'site_id' => ['required', 'integer', 'exists:sites,id'],
            'department' => ['required', 'string', 'max:255'],
            'isUrgent' => ['required', Rule::in(['Low Priority', 'Medium Priority', 'High Priority'])],
            'station' => ['required', 'string', 'max:255'],
            'start' => ['required', 'date_format:Y-m-d H:i:s'],
            'end' => ['required', 'date_format:Y-m-d H:i:s', 'after_or_equal:start'],
            'details' => ['required', 'string'],
            'follow_up_reason' => ['required', 'string', 'max:10000'],
            'files' => ['sometimes', 'array'],
            'files.*' => ['required', 'file', 'max:10240'],
        ]);
        unset($data['files']);

        $requestor = User::findOrFail($data['requestor_id']);
        if (blank($requestor->email)) {
            throw ValidationException::withMessages([
                'requestor_id' => 'The selected requestor has no email address to send the acknowledgement to.',
            ]);
        }

        $paths = [];
        $ticket = null;
        try {
            foreach ($request->file('files', []) as $file) {
                $path = $file->store('unified/'.now()->year.'/follow-up', ['disk' => 's3', 'visibility' => 'private']);
                if ($path === false) {
                    throw new RuntimeException('Could not store the follow-up ticket attachment.');
                }
                $paths[] = $path;
            }

            DB::transaction(function () use ($data, $paths, $user, $requestor, &$ticket) {
                $ticket = FollowUpTicket::create([
                    ...$data, 'created_by' => $user->id, 'assigned_to' => $user->id, 'attachments' => $paths,
                ]);
                $ticket->ticket_id = sprintf('IT-FU%s%06d', $ticket->created_at->format('dmy'), $ticket->id);
                $ticket->save();
                $this->sendAcknowledgementEmail($ticket, $requestor, $user);
            });
        } catch (Throwable $exception) {
            // The ticketing tables are MyISAM, so a failed transaction does not remove the new row.
            if ($ticket?->getKey()) {
                FollowUpTicket::whereKey($ticket->getKey())->delete();
            }
            if ($paths && ! Storage::disk('s3')->delete($paths)) {
                report(new RuntimeException('Could not clean up failed follow-up ticket attachments.'));
            }
            throw $exception;
        }

        return response()->json(['result' => 'success', 'ticket_id' => $ticket->ticket_id], 201);
    }

    public function acknowledge(Request $request, string $ticket_id): Response
    {
        if (! $request->hasValidSignature()) {
            return $this->acknowledgementPage($request, 403, [
                'success' => false,
                'title' => 'Invalid Link',
                'message' => 'This acknowledgement link is invalid. Please use the button in the email you received.',
            ]);
        }

        $ticket = FollowUpTicket::where('ticket_id', $ticket_id)->first();
        if (! $ticket) {
            return $this->acknowledgementPage($request, 404, [
                'success' => false,
                'title' => 'Ticket Not Found',
                'message' => 'This follow-up ticket no longer exists.',
            ]);
        }

        // A single conditional update, so only the first click can acknowledge the ticket.
        $acknowledged = FollowUpTicket::whereKey($ticket->id)
            ->whereNull('acknowledged_at')
            ->update(['status' => self::STATUS_CLOSED, 'acknowledged_at' => now()]);
        $ticket->refresh();

        if ($acknowledged) {
            try {
                $this->addToRegularTickets($ticket);
            } catch (Throwable $exception) {
                // MyISAM tables cannot roll back, so reopen the ticket to let the requestor retry.
                FollowUpTicket::whereKey($ticket->id)
                    ->update(['status' => self::STATUS_PENDING, 'acknowledged_at' => null]);
                throw $exception;
            }
        }

        return $this->acknowledgementPage($request, 200, [
            'success' => true,
            'title' => $acknowledged ? 'Acknowledged' : 'Already Acknowledged',
            'message' => $acknowledged
                ? "Thank you. Follow-up ticket {$ticket->ticket_id} is now Closed."
                : "Follow-up ticket {$ticket->ticket_id} was already acknowledged.",
            'acknowledged_at' => $ticket->acknowledged_at?->toIso8601String(),
        ]);
    }

    private function acknowledgementPage(Request $request, int $status, array $props): Response
    {
        return Inertia::render('follow_up_ticket/acknowledged', $props)
            ->toResponse($request)
            ->setStatusCode($status);
    }

    private function sendAcknowledgementEmail(FollowUpTicket $ticket, User $requestor, User $creator): void
    {
        $ticket->loadMissing(['category:id,name', 'site:id,name']);

        try {
            Mail::to($requestor->email)->send(new FollowUpTicketMail([
                'ticket_id' => $ticket->ticket_id,
                'requestor' => $requestor->name,
                'created_by' => $creator->name,
                'department' => $ticket->department,
                'category' => $ticket->category?->name,
                'site' => $ticket->site?->name,
                'station' => $ticket->station,
                'isUrgent' => $ticket->isUrgent,
                'start' => Carbon::parse($ticket->start)->format(self::DATE_FORMAT),
                'end' => Carbon::parse($ticket->end)->format(self::DATE_FORMAT),
                'details' => $this->plainText($ticket->details),
                'follow_up_reason' => $ticket->follow_up_reason,
                'acknowledgeUrl' => URL::signedRoute('follow_up_tickets.acknowledge', [
                    'ticket_id' => $ticket->ticket_id,
                ]),
            ]));
        } catch (Throwable $exception) {
            report($exception);
            abort(502, 'The follow-up ticket was not created because the acknowledgement email could not be sent.');
        }
    }

    // Copies an acknowledged follow-up into the regular tickets, so it shows in My Tickets and Internal Request.
    private function addToRegularTickets(FollowUpTicket $followUp): void
    {
        $ticket = Ticket::firstOrNew(['ticket_id' => $followUp->ticket_id]);
        if ($ticket->exists) {
            return;
        }

        $followUp->loadMissing(['site', 'requestor:id,name']);
        $ticket->fill([
            'user_id' => $followUp->requestor_id,
            'category_id' => $followUp->category_id,
            'site_id' => $followUp->site_id,
            'details' => $followUp->details,
            'station' => $followUp->station,
            'location' => TicketController::resolve_location_from_site($followUp->site),
            'assigned_to' => $followUp->assigned_to ?? $followUp->created_by,
            'department' => self::IT_DEPARTMENT,
            'status' => self::STATUS_CLOSED,
            'isUrgent' => $followUp->isUrgent,
            'start' => Carbon::parse($followUp->start)->format(self::DATE_FORMAT),
            'end' => Carbon::parse($followUp->end)->format(self::DATE_FORMAT),
        ]);
        $ticket->created_at = $followUp->created_at;
        $ticket->save();

        Activity::create([
            'ticket_id' => $ticket->id,
            'user_id' => $followUp->created_by,
            'message' => 'created follow-up ticket on behalf of '.e($followUp->requestor?->name),
            'type' => 'create',
        ]);
        Activity::create([
            'ticket_id' => $ticket->id,
            'user_id' => $followUp->requestor_id,
            'message' => 'acknowledged the follow-up ticket',
            'type' => 'status_change',
        ]);
    }

    private function plainText(string $html): string
    {
        $text = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6]|\/tr)\b[^>]*>/i', "\n", $html);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace("/\n{3,}/", "\n\n", $text));
    }

    private function visibleTo(User $user): Builder
    {
        return FollowUpTicket::query()
            ->when($user->department !== self::IT_DEPARTMENT, fn ($query) => $query->where('requestor_id', $user->id));
    }
}
