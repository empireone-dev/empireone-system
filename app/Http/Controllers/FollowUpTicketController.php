<?php

namespace App\Http\Controllers;

use App\Models\FollowUpTicket;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class FollowUpTicketController extends Controller
{
    private const IT_DEPARTMENT = 'IT Department';

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $tickets = FollowUpTicket::query()
            ->when($user->department !== self::IT_DEPARTMENT, fn ($query) => $query->where('requestor_id', $user->id))
            ->with(['requestor:id,name', 'creator:id,name', 'site:id,name'])
            ->orderByDesc('id')
            ->paginate(10, [
                'id', 'ticket_id', 'requestor_id', 'created_by', 'site_id', 'department',
                'isUrgent', 'status', 'follow_up_reason', 'created_at',
            ]);

        return response()->json($tickets);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->department === self::IT_DEPARTMENT, 403, 'Only IT staff can create follow-up tickets.');

        $data = $request->validate([
            'requestor_id' => ['required', 'integer', 'exists:users,id'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('department', self::IT_DEPARTMENT)],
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

        $paths = [];
        try {
            foreach ($request->file('files', []) as $file) {
                $path = $file->store('unified/'.now()->year.'/follow-up', ['disk' => 's3', 'visibility' => 'private']);
                if ($path === false) {
                    throw new RuntimeException('Could not store the follow-up ticket attachment.');
                }
                $paths[] = $path;
            }

            $ticket = DB::transaction(function () use ($data, $paths, $user) {
                $ticket = FollowUpTicket::create([...$data, 'created_by' => $user->id, 'attachments' => $paths]);
                $ticket->ticket_id = sprintf('IT-FU%s%06d', $ticket->created_at->format('dmy'), $ticket->id);
                $ticket->save();

                return $ticket;
            });
        } catch (Throwable $exception) {
            if ($paths && ! Storage::disk('s3')->delete($paths)) {
                report(new RuntimeException('Could not clean up failed follow-up ticket attachments.'));
            }
            throw $exception;
        }

        return response()->json(['result' => 'success', 'ticket_id' => $ticket->ticket_id], 201);
    }
}
