<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class JoinController extends Controller
{
    public function show(Room $room)
    {
        // TODO: guard against joining an ended room

        return Inertia::render('Join/Show', [
            'room' => $room->only('title', 'uuid'),
        ]);
    }

    public function store(Request $request, Room $room)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        try {
            DB::beginTransaction();

            $participant = $room->participants()->create([
                'name' => $validated['name'],
                'joined_at' => now(),
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();
            info('Failed to join room: '.$e->getMessage());

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to join room. Please try again.']);

            return back();
        }

        $request->session()->put($room->participantSessionKey(), $participant->name);

        return redirect()->route('join.room', $room->uuid);
    }

    public function room(Request $request, Room $room)
    {
        $participantName = $request->session()->get($room->participantSessionKey());

        if ($participantName === null) {
            return redirect()->route('join.show', $room->uuid);
        }

        $room->load('messages');

        return Inertia::render('Join/Room', [
            'room' => $room,
            'participantName' => $participantName,
        ]);
    }
}
