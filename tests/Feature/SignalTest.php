<?php

use App\Events\IceCandidate;
use App\Events\PeerReady;
use App\Events\WebRtcAnswer;
use App\Events\WebRtcOffer;
use App\Models\Room;
use Illuminate\Support\Facades\Event;

it('broadcasts a WebRTC offer to the room', function () {
    Event::fake([WebRtcOffer::class]);

    $room = Room::factory()->create();

    $this->postJson("/signal/{$room->uuid}/offer", ['sdp' => 'fake-offer-sdp'])
        ->assertOk()
        ->assertJson(['status' => 'ok']);

    Event::assertDispatched(
        WebRtcOffer::class,
        fn (WebRtcOffer $event) => $event->room->is($room) && $event->sdp === 'fake-offer-sdp',
    );
});

it('broadcasts a WebRTC answer to the room', function () {
    Event::fake([WebRtcAnswer::class]);

    $room = Room::factory()->create();

    $this->postJson("/signal/{$room->uuid}/answer", ['sdp' => 'fake-answer-sdp'])
        ->assertOk();

    Event::assertDispatched(
        WebRtcAnswer::class,
        fn (WebRtcAnswer $event) => $event->room->is($room) && $event->sdp === 'fake-answer-sdp',
    );
});

it('broadcasts an ICE candidate to the room', function () {
    Event::fake([IceCandidate::class]);

    $room = Room::factory()->create();

    $this->postJson("/signal/{$room->uuid}/ice", ['candidate' => 'fake-candidate'])
        ->assertOk();

    Event::assertDispatched(
        IceCandidate::class,
        fn (IceCandidate $event) => $event->room->is($room) && $event->candidate === 'fake-candidate',
    );
});

it('announces an authenticated user as the interviewer', function () {
    Event::fake([PeerReady::class]);

    $room = Room::factory()->create();

    $this->actingAs($room->interviewer)
        ->postJson("/signal/{$room->uuid}/ready")
        ->assertOk();

    Event::assertDispatched(
        PeerReady::class,
        fn (PeerReady $event) => $event->room->is($room) && $event->role === 'interviewer',
    );
});

it('announces a guest as the candidate', function () {
    Event::fake([PeerReady::class]);

    $room = Room::factory()->create();

    $this->postJson("/signal/{$room->uuid}/ready")
        ->assertOk();

    Event::assertDispatched(
        PeerReady::class,
        fn (PeerReady $event) => $event->room->is($room) && $event->role === 'candidate',
    );
});

it('rejects a signal with a missing payload', function () {
    $room = Room::factory()->create();

    $this->postJson("/signal/{$room->uuid}/offer", [])
        ->assertStatus(422);
});
