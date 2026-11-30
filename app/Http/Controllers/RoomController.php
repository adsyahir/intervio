<?php

namespace App\Http\Controllers;

use App\Events\CallEnded;
use App\Events\CallStarted;
use App\Events\MessageSent;
use App\Models\Message;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RoomController extends Controller
{
    public function index(Request $request)
    {

        try {
            $rooms = $request->user()->rooms()->get();

            return Inertia::render('Rooms/Index', [
                'rooms' => $rooms ?? [],
            ]);
        } catch (\Exception $e) {
            info('Error fetching rooms: '.$e->getMessage());
        }
    }

    public function create()
    {
        return Inertia::render('Rooms/Create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'scheduled_at' => 'nullable|date',
        ]);

        try {

            DB::beginTransaction();

            Room::create([
                'title' => $request->title,
                'scheduled_at' => $request->scheduled_at,
                'user_id' => $request->user()->id, // Ensure the user_id is set
            ]);

            DB::commit();

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Room created successfully!']);

            return redirect()->route('rooms.index');
        } catch (\Exception $e) {
            DB::rollBack();
            info('Error creating room: '.$e->getMessage());

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to create room. Please try again.']);

            return back();
        }
    }

    public function show(Room $room)
    {
        $room->load('messages');

        return Inertia::render('Rooms/Show', [
            'room' => $room,
        ]);
    }

    public function destroy(Room $room)
    {
        info('Attempting to delete room with UUID: '.$room->uuid);
        try {
            $room->delete();

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Room deleted successfully!']);

            return redirect()->route('rooms.index');
        } catch (\Exception $e) {
            info('Error deleting room: '.$e->getMessage());

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to delete room. Please try again.']);

            return back();
        }
    }

    public function start(Room $room)
    {
        try {
            DB::beginTransaction();

            $room->started_at = now();
            $room->status = 'active';
            $room->save();

            DB::commit();

            CallStarted::dispatch($room);

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Call started!']);

            return back();
        } catch (\Exception $e) {
            DB::rollBack();
            info('Error starting room: '.$e->getMessage());

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to start the call. Please try again.']);

            return back();
        }
    }

    public function end(Room $room)
    {
        try {
            DB::beginTransaction();

            $room->ended_at = now();
            $room->status = 'ended';
            $room->save();

            DB::commit();

            CallEnded::dispatch($room);

            Inertia::flash('toast', ['type' => 'success', 'message' => 'Call ended.']);

            return back();
        } catch (\Exception $e) {
            DB::rollBack();
            info('Error ending room: '.$e->getMessage());

            Inertia::flash('toast', ['type' => 'error', 'message' => 'Failed to end the call. Please try again.']);

            return back();
        }
    }

    public function messages(Request $request, Room $room)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:1000',
        ]);

        $user = $request->user();

        if ($user) {
            $senderName = $user->name;
            $senderRole = $user->role;
        } else {
            $senderName = $request->session()->get($room->participantSessionKey());
            $senderRole = 'candidate';
        }

        abort_if($senderName === null, 403, 'You must join the room before sending messages.');

        $message = Message::create([
            'room_id' => $room->id,
            'sender_name' => $senderName,
            'sender_role' => $senderRole,
            'body' => $validated['body'],
        ]);

        MessageSent::dispatch($room, $message);

        return back();
    }
}
