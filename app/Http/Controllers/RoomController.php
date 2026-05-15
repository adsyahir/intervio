<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $rooms = $request->user()->rooms()->latest()->get();

        return Inertia::render('Rooms/Index', [
            'rooms' => $rooms,
        ]);
    }

    public function create()
    {
        return Inertia::render('Rooms/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'scheduled_at' => ['nullable', 'date', 'after:now'],
        ]);

        $slug = Str::slug($validated['title']);
        $original = $slug;
        $counter = 1;
        while (Room::where('slug', $slug)->exists()) {
            $slug = $original . '-' . $counter++;
        }

        $room = $request->user()->rooms()->create([
            'title' => $validated['title'],
            'slug' => $slug,
            'scheduled_at' => $validated['scheduled_at'] ?? null,
        ]);

        return redirect()->route('rooms.show', $room->slug);
    }

    public function show(Room $room)
    {
        $room->load(['participants', 'messages']);

        return Inertia::render('Rooms/Show', [
            'room' => $room,
        ]);
    }

    public function start(Room $room)
    {
        $room->update([
            'status' => 'active',
            'started_at' => now(),
        ]);

        broadcast(new \App\Events\CallStarted($room))->toOthers();

        return back();
    }

    public function end(Room $room)
    {
        $room->update([
            'status' => 'ended',
            'ended_at' => now(),
        ]);

        broadcast(new \App\Events\CallEnded($room))->toOthers();

        return back();
    }
}
