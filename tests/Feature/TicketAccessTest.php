<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TicketAccessTest extends TestCase
{
    use RefreshDatabase;

    // Migrations run without Mockery, so the suite also runs on a --no-dev install.
    public $mockConsoleOutput = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    // Plain create instead of User::factory(), so the test does not need faker.
    private function makeUser(string $role): User
    {
        return User::create([
            'name'     => ucfirst($role) . ' ' . uniqid(),
            'email'    => uniqid($role) . '@example.test',
            'password' => 'password',
            'role'     => $role,
        ]);
    }

    private function ticketFor(User $owner, array $attrs = []): Ticket
    {
        return Ticket::create($attrs + [
            'ticket_number' => 'T-' . uniqid(),
            'title'         => 'Printer broken',
            'description'   => 'It does not print',
            'priority'      => 'low',
            'status'        => Ticket::STATUS_NEW,
            'user_id'       => $owner->id,
        ]);
    }

    public function test_user_sees_only_own_tickets(): void
    {
        $alice = $this->makeUser('user');
        $bob = $this->makeUser('user');
        $this->ticketFor($alice, ['title' => 'Alice ticket']);
        $this->ticketFor($bob, ['title' => 'Bob ticket']);

        $this->actingAs($alice)->get('/user/tickets')
            ->assertOk()
            ->assertSee('Alice ticket')
            ->assertDontSee('Bob ticket');
    }

    public function test_user_can_create_ticket_with_numbered_id(): void
    {
        $user = $this->makeUser('user');
        $category = Category::create(['name' => 'Hardware', 'description' => 'PCs']);

        $payload = [
            'title' => 'Laptop', 'category_id' => $category->id,
            'priority' => 'high', 'description' => 'Screen is black',
        ];
        $this->actingAs($user)->post('/user/tickets', $payload)->assertRedirect('/user/tickets');
        $this->actingAs($user)->post('/user/tickets', $payload)->assertRedirect('/user/tickets');

        $numbers = Ticket::orderBy('id')->pluck('ticket_number', 'id');
        $this->assertCount(2, $numbers);
        foreach ($numbers as $id => $number) {
            $this->assertSame('TCK-' . now()->format('Ymd') . '-' . $id, $number);
        }
    }

    public function test_technician_cannot_touch_ticket_not_assigned_to_them(): void
    {
        $owner = $this->makeUser('user');
        $tech = $this->makeUser('it_support');
        $ticket = $this->ticketFor($owner);

        $this->actingAs($tech)->get("/technician/tickets/{$ticket->id}")->assertForbidden();
        $this->actingAs($tech)
            ->put("/technician/tickets/{$ticket->id}", ['status' => 'resolved', 'priority' => 'low'])
            ->assertForbidden();
        $this->assertSame(Ticket::STATUS_NEW, $ticket->fresh()->status);
    }

    public function test_agent_assigns_technician_and_technician_resolves(): void
    {
        $owner = $this->makeUser('user');
        $agent = $this->makeUser('helpdesk_agent');
        $tech = $this->makeUser('it_support');
        $ticket = $this->ticketFor($owner);

        // Only technicians can be assigned.
        $this->actingAs($agent)
            ->post("/agent/tickets/{$ticket->id}/assign", ['technician_id' => $owner->id])
            ->assertSessionHasErrors('technician_id');

        $this->actingAs($agent)->get("/agent/tickets/{$ticket->id}")->assertOk()->assertSee($tech->name);
        $this->actingAs($agent)
            ->post("/agent/tickets/{$ticket->id}/assign", ['technician_id' => $tech->id])
            ->assertSessionHasNoErrors();

        $ticket->refresh();
        $this->assertSame($tech->id, (int) $ticket->assignee_id);
        $this->assertSame(Ticket::STATUS_ON_GOING, $ticket->status);

        $this->actingAs($tech)
            ->put("/technician/tickets/{$ticket->id}", ['status' => 'resolved', 'priority' => 'low'])
            ->assertSessionHasNoErrors();
        $this->actingAs($tech)
            ->post("/technician/tickets/{$ticket->id}/reply", ['note' => 'Fixed the cable'])
            ->assertSessionHasNoErrors();

        $this->assertSame(Ticket::STATUS_RESOLVED, $ticket->fresh()->status);
        $this->assertSame(3, $ticket->logs()->count());
    }

    public function test_only_allowed_users_can_download_attachment(): void
    {
        Storage::fake();
        $alice = $this->makeUser('user');
        $bob = $this->makeUser('user');
        $ticket = $this->ticketFor($alice);
        Storage::put('attachments/shot.png', 'png-bytes');
        $attachment = $ticket->attachments()->create(['file_path' => 'attachments/shot.png']);
        $missing = $ticket->attachments()->create(['file_path' => 'attachments/gone.png']);

        $this->actingAs($bob)->get("/attachments/{$attachment->id}")->assertForbidden();
        $this->actingAs($alice)->get("/attachments/{$attachment->id}")->assertOk();
        $this->actingAs($alice)->get("/attachments/{$missing->id}")->assertNotFound();
    }

    public function test_failed_logins_lock_only_that_email(): void
    {
        $victim = $this->makeUser('user');
        $other = $this->makeUser('user');

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $victim->email, 'password' => 'wrong']);
        }
        // Right password is still refused while locked.
        $this->post('/login', ['email' => $victim->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // Someone else from the same IP can still log in.
        $this->post('/login', ['email' => $other->email, 'password' => 'password'])
            ->assertRedirect('/user/dashboard');
        $this->assertAuthenticatedAs($other);
    }

    public function test_admin_cannot_delete_user_with_tickets(): void
    {
        $admin = $this->makeUser('admin');
        $owner = $this->makeUser('user');
        $this->ticketFor($owner);

        $this->actingAs($admin)->delete("/admin/users/{$owner->id}")->assertSessionHas('error');
        $this->assertNotNull($owner->fresh());
    }
}
