import { onMounted, onUnmounted } from 'vue';
import type { Message } from '@/types';

type EchoChannel = {
    here: (callback: (users: unknown[]) => void) => EchoChannel;
    joining: (callback: (user: unknown) => void) => EchoChannel;
    leaving: (callback: (user: unknown) => void) => EchoChannel;
    listen: (event: string, callback: (...args: unknown[]) => void) => EchoChannel;
};

export function useRoom(
    slug: string,
    callbacks: {
        onMessage?: (message: Message) => void;
        onCallStarted?: (data: { started_at: string }) => void;
        onCallEnded?: (data: { ended_at: string }) => void;
        onCandidateJoined?: (data: { name: string; joined_at: string }) => void;
        onWebRtcOffer?: (data: { sdp: string }) => void;
        onWebRtcAnswer?: (data: { sdp: string }) => void;
        onIceCandidate?: (data: { candidate: string }) => void;
        onHere?: (users: unknown[]) => void;
        onJoining?: (user: unknown) => void;
        onLeaving?: (user: unknown) => void;
    },
) {
    let channel: EchoChannel | null = null;
    let privateChannel: EchoChannel | null = null;

    onMounted(() => {
        if (!window.Echo) {
            return;
        }

        channel = window.Echo.join(`room.${slug}`)
            .here((users) => callbacks.onHere?.(users))
            .joining((user) => callbacks.onJoining?.(user))
            .leaving((user) => callbacks.onLeaving?.(user))
            .listen('MessageSent', (e: unknown) => callbacks.onMessage?.(e as Message))
            .listen('CallStarted', (e: unknown) => callbacks.onCallStarted?.(e as { started_at: string }))
            .listen('CallEnded', (e: unknown) => callbacks.onCallEnded?.(e as { ended_at: string }))
            .listen('CandidateJoined', (e: unknown) => callbacks.onCandidateJoined?.(e as { name: string; joined_at: string }));

        privateChannel = window.Echo.private(`room.${slug}`)
            .listen('WebRtcOffer', (e: unknown) => callbacks.onWebRtcOffer?.(e as { sdp: string }))
            .listen('WebRtcAnswer', (e: unknown) => callbacks.onWebRtcAnswer?.(e as { sdp: string }))
            .listen('IceCandidate', (e: unknown) => callbacks.onIceCandidate?.(e as { candidate: string }));
    });

    onUnmounted(() => {
        if (channel) {
            window.Echo.leave(`room.${slug}`);
        }
        if (privateChannel) {
            window.Echo.leave(`room.${slug}`);
        }
    });
}
