<?php

use App\Events\CallEnded;
use App\Events\CallStarted;
use App\Models\Room;
use Illuminate\Support\Facades\Event;

it('marks the room active and broadcasts CallStarted', function () {
    Event::fake([CallStarted::class]);

    $room = Room::factory()->create(['status' => 'waiting']);

    $this->actingAs($room->interviewer)
        ->post("/rooms/{$room->uuid}/start")
        ->assertRedirect();

    expect($room->fresh())
        ->status->toBe('active')
        ->started_at->not->toBeNull();

    Event::assertDispatched(CallStarted::class);
});

it('marks the room ended and broadcasts CallEnded', function () {
    Event::fake([CallEnded::class]);

    $room = Room::factory()->create(['status' => 'active']);

    $this->actingAs($room->interviewer)
        ->post("/rooms/{$room->uuid}/end")
        ->assertRedirect();

    expect($room->fresh())
        ->status->toBe('ended')
        ->ended_at->not->toBeNull();

    Event::assertDispatched(CallEnded::class);
});

it('requires authentication to end a call', function () {
    $room = Room::factory()->create(['status' => 'active']);

    $this->post("/rooms/{$room->uuid}/end")
        ->assertRedirect('/login');

    expect($room->fresh()->status)->toBe('active');
});
