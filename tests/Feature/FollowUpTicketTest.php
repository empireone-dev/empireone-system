<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\FollowUpTicket;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;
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
            '2025_07_10_114832_create_activities_table',
            '2026_12_08_005257_create_follow_up_tickets_table',
            '2026_12_08_175500_set_follow_up_tickets_status_to_pending_acknowledgement',
            '2026_12_08_190000_add_assigned_to_and_acknowledged_at_to_follow_up_tickets_table',
        ] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
        Schema::table('users', function (Blueprint $table) {
            $table->string('department');
            $table->string('location')->nullable();
        });
        Schema::table('categories', function (Blueprint $table) {
            $table->string('department');
            $table->string('name')->nullable();
        });
        Schema::table('sites', fn (Blueprint $table) => $table->string('name'));
        Schema::table('tickets', function (Blueprint $table) {
            foreach (['user_id', 'category_id', 'site_id', 'assigned_to'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['ticket_id', 'location', 'station', 'department', 'status', 'isUrgent', 'start', 'end'] as $column) {
                $table->string($column)->nullable();
            }
            $table->longText('details')->nullable();
        });
        Schema::table('activities', function (Blueprint $table) {
            $table->unsignedBigInteger('ticket_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->longText('message')->nullable();
            $table->string('type')->nullable();
        });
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
            ...$payload, 'ticket_id' => $response->json('ticket_id'), 'created_by' => $it->id, 'status' => 'Pending Acknowledgement',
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

    public function test_it_staff_and_the_requestor_can_open_a_ticket_but_other_users_cannot(): void
    {
        Storage::fake('s3');
        $it = $this->user('IT Department');
        $requestor = $this->user('HR Department');
        $other = $this->user('QA Department');
        $this->actingAs($it)->post('/api/follow_up_tickets', [
            ...$this->payload($requestor),
            'files' => [UploadedFile::fake()->create('request.pdf', 12, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $ticket = FollowUpTicket::sole();

        $this->getJson("/api/follow_up_tickets/{$ticket->ticket_id}")
            ->assertOk()
            ->assertJsonPath('ticket_id', $ticket->ticket_id)
            ->assertJsonPath('status', 'Pending Acknowledgement')
            ->assertJsonPath('requestor.name', $requestor->name)
            ->assertJsonPath('creator.name', $it->name)
            ->assertJsonPath('site.name', 'Office')
            ->assertJsonPath('category.department', 'IT Department')
            ->assertJsonPath('follow_up_reason', 'Reported by phone.')
            ->assertJsonPath('attachments.0.name', basename($ticket->attachments[0]))
            ->assertJsonStructure(['attachments' => [['name', 'url']]]);
        $this->actingAs($this->user('IT Department'))->getJson("/api/follow_up_tickets/{$ticket->ticket_id}")->assertOk();
        $this->actingAs($requestor)->getJson("/api/follow_up_tickets/{$ticket->ticket_id}")->assertOk();
        $this->actingAs($other)->getJson("/api/follow_up_tickets/{$ticket->ticket_id}")->assertNotFound();
        $this->actingAs($it)->getJson('/api/follow_up_tickets/IT-FU000000000000')->assertNotFound();
    }

    public function test_requestor_search_matches_names_across_sites_and_prioritizes_the_exact_name(): void
    {
        $url = '/api/follow_up_tickets/requestors';
        $this->getJson($url.'?name=Lee')->assertUnauthorized();
        $users = User::factory()->state(['role' => 'user']);
        $user = $users->create(['department' => 'HR Department', 'name' => 'Robin Kelly', 'email' => 'lee@example.test']);
        $this->actingAs($user)->getJson($url.'?name=Lee')->assertForbidden();

        $it = $users->create(['department' => 'IT Department', 'name' => 'Support Staff']);
        $this->actingAs($it)->getJson($url.'?name=L')->assertUnprocessable()->assertJsonValidationErrors('name');
        $full = $users->create(['department' => 'QA Department', 'location' => 'Carcar', 'name' => 'Morgan Ada Lee']);
        $exact = $users->create(['department' => 'HR Department', 'location' => 'Urdaneta', 'name' => 'Morgan Lee']);

        $this->getJson($url.'?name=morgan%20lee')->assertOk()->assertExactJson([
            ['id' => $exact->id, 'name' => $exact->name],
            ['id' => $full->id, 'name' => $full->name],
        ]);
        $this->getJson($url.'?name=Le')->assertOk()->assertJsonCount(2);
        $this->getJson($url.'?name=%25%25')->assertOk()->assertExactJson([]);

        $users->count(16)->create(['department' => 'HR Department', 'name' => 'Alex Lee']);
        $this->getJson($url.'?name=Le')->assertOk()->assertJsonCount(15);
    }

    public function test_the_ticket_details_require_authentication(): void
    {
        $this->getJson('/api/follow_up_tickets/IT-FU081226000001')->assertUnauthorized();
    }

    public function test_tickets_created_with_the_old_pending_status_become_pending_acknowledgement(): void
    {
        $it = $this->user('IT Department');
        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($it))->assertCreated();
        $migration = require database_path('migrations/2026_12_08_175500_set_follow_up_tickets_status_to_pending_acknowledgement.php');

        $migration->down();
        $this->assertSame('Pending', FollowUpTicket::sole()->status);

        $migration->up();
        $this->assertSame('Pending Acknowledgement', FollowUpTicket::sole()->status);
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

    public function test_category_must_belong_to_the_selected_department(): void
    {
        $this->actingAs($this->user('IT Department'));
        $payload = [...$this->payload($this->user('QA Department')), 'department' => 'HR Department'];

        $this->postJson('/api/follow_up_tickets', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors(['category_id']);
        $this->assertDatabaseCount('follow_up_tickets', 0);

        $hrCategory = DB::table('categories')->insertGetId(['department' => 'HR Department', 'name' => 'Leave Request']);
        $this->postJson('/api/follow_up_tickets', [...$payload, 'category_id' => $hrCategory])->assertCreated();
        $this->assertDatabaseHas('follow_up_tickets', ['department' => 'HR Department', 'category_id' => $hrCategory]);
    }

    public function test_creating_a_ticket_assigns_the_creator_and_emails_the_requestor(): void
    {
        $it = $this->user('IT Department');
        $requestor = $this->user('HR Department');

        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($requestor))->assertCreated();

        $ticket = FollowUpTicket::sole();
        $this->assertSame($it->id, $ticket->assigned_to);
        $this->assertNull($ticket->acknowledged_at);
        $this->getJson("/api/follow_up_tickets/{$ticket->ticket_id}")->assertJsonPath('assignee.name', $it->name);
        $this->getJson('/api/follow_up_tickets')->assertJsonPath('data.0.assignee.name', $it->name);

        $email = $this->sentEmails()[0];
        $this->assertCount(1, $this->sentEmails());
        $this->assertSame($requestor->email, $email->getTo()[0]->getAddress());
        $this->assertStringContainsString($ticket->ticket_id, $email->getSubject());
        $html = $email->getHtmlBody();
        foreach ([
            e($requestor->name), e($it->name), $ticket->ticket_id, 'Printer Concern', 'Office', 'Desk 24',
            'December 10, 2026 9:00 AM - December 11, 2026 4:00 PM',
            "Printer offline<br />\nSecond &lt;line&gt;", 'Reported by phone.', 'I Acknowledge',
        ] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('<script', $html);
    }

    public function test_the_email_link_closes_the_ticket_once_and_adds_it_to_the_regular_lists(): void
    {
        $it = $this->user('IT Department', 'Carcar');
        $requestor = $this->user('HR Department', 'Carcar');
        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($requestor))->assertCreated();
        $followUp = FollowUpTicket::sole();
        $link = $this->acknowledgeLink();
        auth()->forgetGuards();

        $this->actingAs($requestor)->getJson('/api/get_tickets_by_user')->assertJsonPath('total', 0);
        auth()->forgetGuards();

        $this->travelTo('2026-12-09 08:30:00');
        $this->withoutVite()->get($link)->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->component('follow_up_ticket/acknowledged', false)
                ->where('success', true)->where('title', 'Acknowledged')
                ->where('acknowledged_at', now()->toIso8601String())
        );

        $followUp->refresh();
        $this->assertSame('Closed', $followUp->status);
        $this->assertTrue(now()->equalTo($followUp->acknowledged_at));
        $ticket = Ticket::sole();
        $this->assertSame([
            'ticket_id' => $followUp->ticket_id, 'user_id' => $requestor->id, 'assigned_to' => $it->id,
            'department' => 'IT Department', 'location' => 'Carcar', 'status' => 'Closed',
            'details' => '<p>Printer offline<br>Second &lt;line&gt;</p><script>alert(1)</script>',
            'start' => 'December 10, 2026 9:00 AM', 'end' => 'December 11, 2026 4:00 PM',
        ], $ticket->only([
            'ticket_id', 'user_id', 'assigned_to', 'department', 'location', 'status', 'details', 'start', 'end',
        ]));
        $this->assertTrue($followUp->created_at->equalTo($ticket->created_at));
        $this->assertSame([$it->id, $requestor->id], Activity::where('ticket_id', $ticket->id)->pluck('user_id')->all());

        $this->travelTo('2026-12-10 08:30:00');
        $this->get($link)->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page->where('title', 'Already Acknowledged')
                ->where('acknowledged_at', $followUp->acknowledged_at->toIso8601String())
        );
        $this->assertTrue($followUp->acknowledged_at->equalTo($followUp->fresh()->acknowledged_at));
        $this->assertDatabaseCount('tickets', 1);
        $this->assertDatabaseCount('activities', 2);

        $this->actingAs($requestor)->getJson('/api/get_tickets_by_user')->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.ticket_id', $followUp->ticket_id)
            ->assertJsonPath('data.0.status', 'Closed')
            ->assertJsonPath('data.0.user.name', $requestor->name)
            ->assertJsonPath('data.0.assigned_to.name', $it->name);
        $this->getJson("/api/follow_up_tickets/{$followUp->ticket_id}")->assertOk()->assertJsonPath('status', 'Closed');
        $this->actingAs($this->user('IT Department', 'Carcar'))->getJson('/api/get_tickets_by_internal')
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.ticket_id', $followUp->ticket_id);
        $this->actingAs($this->user('IT Department', 'Urdaneta'))->getJson('/api/get_tickets_by_internal')
            ->assertJsonPath('total', 0);
    }

    public function test_an_invalid_link_does_not_acknowledge_the_ticket(): void
    {
        $it = $this->user('IT Department');
        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($it))->assertCreated();
        $this->postJson('/api/follow_up_tickets', $this->payload($it))->assertCreated();
        [$first, $second] = FollowUpTicket::orderBy('id')->get()->all();
        $link = $this->acknowledgeLink();
        auth()->forgetGuards();

        $this->withoutVite();
        $this->get("/follow_up_tickets/{$first->ticket_id}/acknowledge")->assertForbidden();
        $this->get(str_replace($first->ticket_id, $second->ticket_id, $link))->assertForbidden()
            ->assertInertia(fn (AssertableInertia $page) => $page->where('success', false));

        $this->assertSame(2, FollowUpTicket::where('status', 'Pending Acknowledgement')->whereNull('acknowledged_at')->count());
        $this->assertDatabaseCount('tickets', 0);

        $first->delete();
        $this->get($link)->assertNotFound();
    }

    public function test_no_ticket_is_kept_when_the_email_cannot_be_sent(): void
    {
        $disk = Storage::fake('s3');
        $it = $this->user('IT Department');
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP is down.'));

        $this->actingAs($it)->post('/api/follow_up_tickets', [
            ...$this->payload($it),
            'files' => [UploadedFile::fake()->create('request.pdf', 12, 'application/pdf')],
        ], ['Accept' => 'application/json'])->assertStatus(502)
            ->assertJsonPath('message', 'The follow-up ticket was not created because the acknowledgement email could not be sent.');

        $this->assertDatabaseCount('follow_up_tickets', 0);
        $this->assertSame([], $disk->allFiles());
    }

    public function test_a_requestor_without_an_email_address_is_rejected(): void
    {
        $it = $this->user('IT Department');
        $requestor = $this->user('HR Department');
        DB::table('users')->where('id', $requestor->id)->update(['email' => '']);

        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($requestor))
            ->assertUnprocessable()->assertJsonValidationErrors(['requestor_id']);
        $this->assertDatabaseCount('follow_up_tickets', 0);
    }

    public function test_the_ticket_stays_pending_when_it_cannot_be_added_to_the_regular_tickets(): void
    {
        $it = $this->user('IT Department');
        $this->actingAs($it)->postJson('/api/follow_up_tickets', $this->payload($it))->assertCreated();
        $link = $this->acknowledgeLink();
        Ticket::saving(static function () {
            throw new \RuntimeException('Simulated regular ticket write failure.');
        });

        $this->getJson($link)->assertServerError();

        $followUp = FollowUpTicket::sole();
        $this->assertSame('Pending Acknowledgement', $followUp->status);
        $this->assertNull($followUp->acknowledged_at);
        $this->assertDatabaseCount('tickets', 0);
    }

    private function sentEmails(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->map(fn ($message) => $message->getOriginalMessage())->all();
    }

    private function acknowledgeLink(): string
    {
        preg_match('/href="([^"]+acknowledge[^"]*)"/', $this->sentEmails()[0]->getHtmlBody(), $matches);

        return html_entity_decode($matches[1]);
    }

    private function user(string $department, ?string $location = null): User
    {
        return User::factory()->create(['department' => $department, 'location' => $location, 'role' => 'user']);
    }

    private function payload(User $requestor): array
    {
        return [
            'requestor_id' => $requestor->id,
            'department' => 'IT Department',
            'category_id' => DB::table('categories')->insertGetId(['department' => 'IT Department', 'name' => 'Printer Concern']),
            'site_id' => DB::table('sites')->insertGetId(['name' => 'Office']),
            'station' => 'Desk 24',
            'isUrgent' => 'Medium Priority',
            'start' => '2026-12-10 09:00:00',
            'end' => '2026-12-11 16:00:00',
            'details' => '<p>Printer offline<br>Second &lt;line&gt;</p><script>alert(1)</script>',
            'follow_up_reason' => 'Reported by phone.',
        ];
    }
}
