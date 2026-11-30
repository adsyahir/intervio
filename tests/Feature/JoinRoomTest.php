<?php

use App\Events\MessageSent;
use App\Models\Room;
use Illuminate\Support\Facades\Event;

it('records the candidate and stores their name in the session when joining', function () {
    $room = Room::factory()->create();

    $response = $this->post("/join/{$room->uuid}", ['name' => 'Jane Candidate']);

    $response->assertRedirect("/join/{$room->uuid}/room");
    $response->assertSessionHas($room->participantSessionKey(), 'Jane Candidate');

    $this->assertDatabaseHas('room_participants', [
        'room_id' => $room->id,
        'name' => 'Jane Candidate',
    ]);
});

it('requires a name to join a room', function () {
    $room = Room::factory()->create();

    $this->post("/join/{$room->uuid}", ['name' => ''])
        ->assertSessionHasErrors('name');
});

it('redirects to the join form when visiting the room without joining', function () {
    $room = Room::factory()->create();

    $this->get("/join/{$room->uuid}/room")
        ->assertRedirect("/join/{$room->uuid}");
});

it('renders the interview room with the candidate name once joined', function () {
    $room = Room::factory()->create();

    $this->withSession([$room->participantSessionKey() => 'Jane Candidate'])
        ->get("/join/{$room->uuid}/room")
        ->assertInertia(fn ($page) => $page
            ->component('Join/Room')
            ->where('participantName', 'Jane Candidate')
        );
});

it('lets a joined guest post a chat message as a candidate', function () {
    Event::fake([MessageSent::class]);

    $room = Room::factory()->create();

    $this->withSession([$room->participantSessionKey() => 'Jane Candidate'])
        ->post("/rooms/{$room->uuid}/messages", ['body' => 'Hello from the candidate']);

    $this->assertDatabaseHas('messages', [
        'room_id' => $room->id,
        'sender_name' => 'Jane Candidate',
        'sender_role' => 'candidate',
        'body' => 'Hello from the candidate',
    ]);

    Event::assertDispatched(MessageSent::class);
});

it('blocks message posting from a guest who has not joined', function () {
    $room = Room::factory()->create();

    $this->post("/rooms/{$room->uuid}/messages", ['body' => 'Sneaky'])
        ->assertForbidden();
});
