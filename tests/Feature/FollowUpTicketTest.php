<?php

namespace Tests\Feature;

use App\Models\FollowUpTicket;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FollowUpTicketTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The legacy migrations omit columns used by the deployed ticketing tables.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.url' => null,
        ]);
        DB::purge('sqlite');
        foreach ([
            '0001_01_01_000000_create_users_table',
            '2025_07_09_151930_create_tickets_table',
            '2025_07_10_105421_create_categories_table',
            '2025_07_10_111410_create_sites_table',
            '2026_12_08_005257_create_follow_up_tickets_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
        Schema::table('users', fn (Blueprint $table) => $table->string('department'));
        Schema::table('categories', fn (Blueprint $table) => $table->string('department'));
        Schema::table('sites', fn (Blueprint $table) => $table->string('name'));
    }

    public function test_it_creates_a_separate_numbered_ticket_for_the_requestor_and_visibility_is_scoped(): void
    {
        Storage::fake('s3');
        $it = $this->user('IT Department');
        $requestor = $this->user('HR Department');
        $other = $this->user('QA Department');
        $payload = $this->payload($requestor);

        $response = $this->actingAs($it)->post('/api/follow_up_tickets', [
            ...$payload,
            'files' => [UploadedFile::fake()->create('request.pdf', 12, 'application/pdf')],
            'created_by' => $other->id,
            'status' => 'Closed',
        ], ['Accept' => 'application/json'])->assertCreated();

        $ticket = FollowUpTicket::sole();
        $this->assertSame('IT-FU'.$ticket->created_at->format('dmy').'000001', $response->json('ticket_id'));
        $this->assertDatabaseHas('follow_up_tickets', [
            ...$payload, 'ticket_id' => $response->json('ticket_id'), 'created_by' => $it->id, 'status' => 'Pending',
        ]);
        $this->assertCount(1, $ticket->attachments);
        Storage::disk('s3')->assertExists($ticket->attachments[0]);
        $this->assertDatabaseCount('tickets', 0);

        $this->postJson('/api/follow_up_tickets', [...$payload, 'requestor_id' => $it->id])->assertCreated();
        $this->actingAs($this->user('IT Department'))->getJson('/api/follow_up_tickets')
            ->assertOk()->assertJsonPath('total', 2)->assertJsonPath('data.0.id', 2);
        $this->actingAs($requestor)->getJson('/api/follow_up_tickets')->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.ticket_id', $ticket->ticket_id)
            ->assertJsonPath('data.0.requestor.name', $requestor->name)
            ->assertJsonPath('data.0.creator.name', $it->name)->assertJsonPath('data.0.site.name', 'Office');
        $this->actingAs($other)->getJson('/api/follow_up_tickets?requestor_id='.$requestor->id)
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_only_authenticated_it_can_create_and_invalid_requests_are_not_saved(): void
    {
        $this->getJson('/api/follow_up_tickets')->assertUnauthorized();
        $this->postJson('/api/follow_up_tickets')->assertUnauthorized();
        $employee = $this->user('HR Department');
        $payload = $this->payload($employee);
        $this->actingAs($employee)->postJson('/api/follow_up_tickets', $payload)->assertForbidden();
        $this->actingAs($this->user('IT Department'))->postJson('/api/follow_up_tickets', [
            ...$payload,
            'requestor_id' => 99999,
            'category_id' => DB::table('categories')->insertGetId(['department' => 'HR Department']),
            'site_id' => 99999,
            'end' => '2025-01-01 09:00:00',
            'follow_up_reason' => '',
            'files' => ['not a file'],
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'requestor_id', 'category_id', 'site_id', 'end', 'follow_up_reason', 'files.0',
        ]);
        $this->assertDatabaseCount('follow_up_tickets', 0);
    }

    public function test_a_failed_save_does_not_leave_a_partial_ticket_or_uploaded_files(): void
    {
        $disk = Storage::fake('s3');
        $user = $this->user('IT Department');
        FollowUpTicket::updating(static function () {
            throw new \RuntimeException('Simulated ticket number write failure.');
        });

        $this->actingAs($user)->post('/api/follow_up_tickets', [
            ...$this->payload($user),
            'files' => [UploadedFile::fake()->create('request.pdf', 12, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertServerError();

        $this->assertDatabaseCount('follow_up_tickets', 0);
        $this->assertSame([], $disk->allFiles());
    }

    private function user(string $department): User
    {
        return User::factory()->create(['department' => $department, 'role' => 'user']);
    }

    private function payload(User $requestor): array
    {
        return [
            'requestor_id' => $requestor->id,
            'department' => $requestor->department,
            'category_id' => DB::table('categories')->insertGetId(['department' => 'IT Department']),
            'site_id' => DB::table('sites')->insertGetId(['name' => 'Office']),
            'station' => 'Desk 24',
            'isUrgent' => 'Medium Priority',
            'start' => '2026-12-10 09:00:00',
            'end' => '2026-12-11 16:00:00',
            'details' => '<p>Printer offline</p>',
            'follow_up_reason' => 'Reported by phone.',
        ];
    }
}
