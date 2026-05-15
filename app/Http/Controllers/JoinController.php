<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Models\RoomParticipant;
use App\Events\CandidateJoined;
use Illuminate\Http\Request;
use Inertia\Inertia;

class JoinController extends Controller
{
    public function show(Room $room)
    {
        if ($room->status === 'ended') {
            return redirect()->route('home')->with('error', 'This interview has ended.');
        }

        return Inertia::render('Join/Show', [
            'room' => $room->only('title', 'slug'),
        ]);
    }

    public function store(Request $request, Room $room)
    {
        if ($room->status === 'ended') {
            return redirect()->route('home')->with('error', 'This interview has ended.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $participant = $room->participants()->create([
            'name' => $validated['name'],
            'joined_at' => now(),
        ]);

        session(['participant_name' => $validated['name']]);
        session(['participant_id' => $participant->id]);

        broadcast(new CandidateJoined($room, $validated['name']))->toOthers();

        return redirect()->route('join.room', $room->slug);
    }

    public function room(Room $room)
    {
        $participantName = session('participant_name');

        if (!$participantName) {
            return redirect()->route('join.show', $room->slug);
        }

        $room->load('messages');

        return Inertia::render('Join/Room', [
            'room' => $room,
            'participantName' => $participantName,
        ]);
    }
}
