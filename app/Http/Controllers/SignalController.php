<?php

namespace App\Http\Controllers;

use App\Models\Room;
use App\Events\WebRtcOffer;
use App\Events\WebRtcAnswer;
use App\Events\IceCandidate;
use Illuminate\Http\Request;

class SignalController extends Controller
{
    public function offer(Request $request, Room $room)
    {
        $validated = $request->validate([
            'sdp' => ['required', 'string'],
        ]);

        broadcast(new WebRtcOffer($room, $validated['sdp']))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    public function answer(Request $request, Room $room)
    {
        $validated = $request->validate([
            'sdp' => ['required', 'string'],
        ]);

        broadcast(new WebRtcAnswer($room, $validated['sdp']))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    public function ice(Request $request, Room $room)
    {
        $validated = $request->validate([
            'candidate' => ['required', 'string'],
        ]);

        broadcast(new IceCandidate($room, $validated['candidate']))->toOthers();

        return response()->json(['status' => 'ok']);
    }
}
