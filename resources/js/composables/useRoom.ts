import type { Message } from '@/types';

type RoomCallbacks = {
    onMessage?: (message: Message) => void;
    onCallStarted?: (data: { started_at: string }) => void;
    onCallEnded?: (data: { ended_at: string }) => void;
    onCandidateJoined?: (data: { name: string; joined_at: string }) => void;
    onWebRtcOffer?: (data: { sdp: string }) => void;
    onWebRtcAnswer?: (data: { sdp: string }) => void;
    onIceCandidate?: (data: { candidate: string }) => void;
    onHere?: (users: unknown[]) => void;
    onJoining?: (user: Record<string, unknown>) => void;
    onLeaving?: (user: Record<string, unknown>) => void;
};

/**
 * Subscribes to a room's broadcast channel — implementation removed so it can
 * be rebuilt. Join the presence channel here and dispatch the callbacks.
 */
export function useRoom(_slug: string, _callbacks: RoomCallbacks) {
    // TODO: join `room.${slug}` and wire Echo events to the callbacks
}
