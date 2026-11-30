<?php

namespace App\Http\Controllers;

use App\Events\IceCandidate;
use App\Events\PeerReady;
use App\Events\WebRtcAnswer;
use App\Events\WebRtcOffer;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignalController extends Controller
{
    public function offer(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'sdp' => ['required', 'string'],
        ]);
        info('sdp received for offer: '.$validated['sdp']);

        broadcast(new WebRtcOffer($room, $validated['sdp']))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    public function answer(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'sdp' => ['required', 'string'],
        ]);
        info('sdp received for answer: '.$validated['sdp']);
        broadcast(new WebRtcAnswer($room, $validated['sdp']))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    public function ice(Request $request, Room $room): JsonResponse
    {
        $validated = $request->validate([
            'candidate' => ['required', 'string'],
        ]);
        info('ICE candidate received: '.$validated['candidate']);
        broadcast(new IceCandidate($room, $validated['candidate']))->toOthers();

        return response()->json(['status' => 'ok']);
    }

    public function ready(Request $request, Room $room): JsonResponse
    {
        $role = $request->user() ? 'interviewer' : 'candidate';

        broadcast(new PeerReady($room, $role))->toOthers();

        return response()->json(['status' => 'ok']);
    }
}
