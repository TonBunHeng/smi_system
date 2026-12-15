<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\AppNotification;
use App\Models\Message;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    private function person(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_each_administrator_has_their_own_read_state_on_the_shared_feed(): void
    {
        [$super, $officer] = [$this->person('super_admin'), $this->person('admin')];
        AppNotification::query()->delete();
        AppNotification::notify('company', 'New partner company');
        $shared = AppNotification::firstOrFail();
        // Opening the page no longer creates deadline alerts.
        Program::query()->update(['end_date' => now()->addDays(3)->toDateString(), 'status' => 'open']);

        $this->actingAs($officer)->get('/notifications')->assertOk()->assertSee('New partner company');
        $this->assertSame(1, AppNotification::count());
        $this->post("/notifications/$shared->id/read")->assertRedirect();
        $this->assertSame(0, AppNotification::unreadCount($officer));
        $this->assertSame(1, AppNotification::unreadCount($super));
        $this->get('/notifications?filter=unread')->assertDontSee('New partner company');

        $this->actingAs($super)->get('/notifications?filter=unread')->assertSee('New partner company');
        $this->post('/notifications/read-all')->assertSessionHas('success');
        $this->assertSame(0, AppNotification::unreadCount($super));
        $this->assertNull($shared->refresh()->read_at);

        // The scheduled reminder creates the deadline alert once.
        $this->artisan('internships:remind')->assertSuccessful();
        $this->artisan('internships:remind')->assertSuccessful();
        $this->assertSame(1, AppNotification::whereNull('user_id')->where('type', 'urgent')->count());
    }

    public function test_students_read_only_their_own_notifications(): void
    {
        [$student, $supervisor] = [$this->person('intern'), $this->person('supervisor')];
        AppNotification::notifyUser($student->id, 'info', 'Your placement starts Monday');
        AppNotification::notifyUser($supervisor->id, 'info', 'Supervisor only');
        $own = AppNotification::where('user_id', $student->id)->latest('id')->firstOrFail();
        $other = AppNotification::where('user_id', $supervisor->id)->latest('id')->firstOrFail();

        $this->actingAs($student)->get('/inbox')->assertOk()->assertSee('Your placement starts Monday')->assertDontSee('Supervisor only');
        $this->post("/inbox/$other->id/read")->assertNotFound();
        $this->assertNull($other->refresh()->read_at);
        $this->post("/inbox/$own->id/read")->assertRedirect();
        $this->assertNotNull($own->refresh()->read_at);
        $this->get('/notifications')->assertForbidden();
    }

    public function test_announcements_reach_their_audience_once(): void
    {
        [$admin, $student, $supervisor] = [$this->person('admin'), $this->person('intern'), $this->person('supervisor')];
        $this->actingAs($admin)->post('/announcements', ['title' => 'Orientation day', 'body' => "Meet in hall A.\nBring your ID.", 'audience' => 'intern', 'publish' => 'now'])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, AppNotification::where('user_id', $student->id)->where('type', 'announcement')->count());
        $this->assertSame(0, AppNotification::where('user_id', $supervisor->id)->where('type', 'announcement')->count());

        $this->post('/announcements', ['title' => 'Too late', 'body' => 'x', 'audience' => 'all', 'publish' => 'later', 'published_at' => now('Asia/Phnom_Penh')->subHour()->format('Y-m-d\TH:i')])
            ->assertSessionHasErrors('published_at');
        $this->post('/announcements', ['title' => 'Supervisor meeting', 'body' => 'Friday at 3 pm.', 'audience' => 'supervisor', 'publish' => 'later',
            'published_at' => now('Asia/Phnom_Penh')->addDay()->format('Y-m-d\TH:i')])->assertSessionHasNoErrors();
        $scheduled = Announcement::where('title', 'Supervisor meeting')->firstOrFail();
        $this->assertSame('scheduled', $scheduled->state());
        $this->assertSame(now()->addDay()->startOfMinute()->timestamp, $scheduled->published_at->timestamp);
        $this->get('/announcements')->assertOk()->assertSee('Orientation day')->assertSee('Supervisor meeting');

        $this->actingAs($student)->get('/announcements/board')->assertOk()->assertSee('Orientation day')->assertSee('Bring your ID.')->assertDontSee('Supervisor meeting');
        $this->get('/announcements')->assertForbidden();
        $this->actingAs($supervisor)->get('/announcements/board')->assertDontSee('Supervisor meeting')->assertDontSee('Orientation day');

        $this->travel(25)->hours();
        $this->artisan('announcements:deliver')->assertSuccessful();
        $this->artisan('announcements:deliver')->assertSuccessful();
        $this->assertSame(1, AppNotification::where('user_id', $supervisor->id)->where('type', 'announcement')->count());
        $this->get('/announcements/board')->assertSee('Supervisor meeting');

        // Correcting a delivered announcement keeps its audience and does not notify again.
        $this->actingAs($admin)->put("/announcements/$scheduled->id", ['title' => 'Supervisor meeting (room 2)', 'body' => 'Friday at 3 pm.', 'audience' => 'all', 'publish' => 'draft'])
            ->assertSessionHasNoErrors();
        $scheduled->refresh();
        $this->assertSame(['Supervisor meeting (room 2)', 'supervisor', 'published'], [$scheduled->title, $scheduled->audience, $scheduled->state()]);
        $this->assertSame(1, AppNotification::where('user_id', $supervisor->id)->where('type', 'announcement')->count());
    }

    public function test_opening_a_conversation_marks_messages_read(): void
    {
        [$student, $supervisor] = [$this->person('intern'), $this->person('supervisor')];
        $this->actingAs($student)->postJson('/messages', ['to_user_id' => $supervisor->id, 'body' => 'Can we meet tomorrow?'])->assertCreated();
        $this->assertSame(1, $supervisor->unreadMessageCount());

        $this->actingAs($supervisor)->getJson("/messages/$student->id")->assertOk()->assertJsonPath('items.0.body', 'Can we meet tomorrow?');
        $this->assertSame(0, $supervisor->unreadMessageCount());
        $this->actingAs($student)->postJson('/messages', ['to_user_id' => $supervisor->id, 'body' => 'Room 4 is free.'])->assertCreated();
        // Opening the messages page selects the conversation with unread messages and marks them read.
        $this->actingAs($supervisor)->get('/messages')->assertOk()->assertSee($student->name)->assertSee('data-feed="'.route('messages.feed', $student).'"', false);
        $this->assertSame(0, $supervisor->unreadMessageCount());
        $this->assertNotNull(Message::firstOrFail()->read_at);
        // The sender's own view does not change the read state of messages they sent.
        $this->actingAs($student)->getJson("/messages/$supervisor->id")->assertOk();
        $this->assertSame(0, $student->unreadMessageCount());

        $token = $student->createToken('test')->plainTextToken;
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/messages', ['to_user_id' => $supervisor->id, 'body' => 'Thanks'])->assertCreated();
        $this->withToken($token)->getJson('/api/contacts')->assertOk()->assertJsonStructure(['items' => [['id', 'name', 'role', 'unread']]]);
        AppNotification::notifyUser($student->id, 'info', 'Mobile notice');
        $this->withToken($token)->getJson('/api/notifications')->assertJsonPath('items.0.read', false);
        $this->withToken($token)->postJson('/api/notifications/read')->assertOk();
        $this->withToken($token)->getJson('/api/notifications')->assertJsonPath('items.0.read', true);
    }
}
