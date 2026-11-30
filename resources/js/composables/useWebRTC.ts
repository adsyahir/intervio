import { onBeforeUnmount, ref } from 'vue';
import { echo } from '@laravel/echo-vue';

/**
 * WebRTC composable.
 *
 * Owns one RTCPeerConnection, the local/remote media streams, and the HTTP
 * transport for signaling. The component stays thin: it wires the Echo
 * listeners and calls the methods below — the offer/answer/ICE mechanics and
 * the duplicated boilerplate live here.
 *
 *   Interviewer (offerer):  initConnection() -> sendOffer()
 *                           on .WebRtcAnswer  -> acceptAnswer()
 *   Candidate (answerer):   initConnection() (on mount)
 *                           on .WebRtcOffer   -> answerOffer()
 *   Both:                   on .IceCandidate  -> addRemoteIce()
 */
const ICE_SERVERS: RTCIceServer[] = [{ urls: 'stun:stun.l.google.com:19302' }];

type SignalAction = 'offer' | 'answer' | 'ice' | 'ready';

export function useWebRTC(roomUuid: string) {
    const localStream = ref<MediaStream | null>(null);
    const remoteStream = ref<MediaStream | null>(null);
    const isMicEnabled = ref(true);
    const isCameraEnabled = ref(true);

    let peerConnection: RTCPeerConnection | null = null;

    // Remote ICE candidates can arrive before the remote description is set — buffer them.
    const pendingCandidates: RTCIceCandidateInit[] = [];

    /** Read Laravel's XSRF-TOKEN cookie so plain fetch() calls pass CSRF checks. */
    function csrfToken(): string {
        const match = document.cookie.match(/XSRF-TOKEN=([^;]+)/);

        return match ? decodeURIComponent(match[1]) : '';
    }

    /** POST a signaling message; the backend broadcasts it to the other peer. */
    async function postSignal(action: SignalAction, body: Record<string, string> = {}) {
        await fetch(`/signal/${roomUuid}/${action}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-XSRF-TOKEN': csrfToken(),
                'X-Socket-Id': echo().socketId() ?? '',
            },
            body: JSON.stringify(body),
        });
    }

    /** Tell the other peer this side is connected and ready to negotiate. */
    async function announceReady(): Promise<void> {
        await postSignal('ready');
    }

    /** Apply ICE candidates that were buffered before the remote description existed. */
    async function flushPendingCandidates() {
        const pc = peerConnection;
        if (!pc?.remoteDescription) {
            return;
        }

        for (const candidate of pendingCandidates) {
            await pc.addIceCandidate(candidate);
        }
        pendingCandidates.length = 0;
    }

    /** Grab mic + camera and build the RTCPeerConnection. Call once before negotiating. */
    async function initConnection(): Promise<void> {
        if (peerConnection) {
            return;
        }

        localStream.value = await navigator.mediaDevices.getUserMedia({ video: true, audio: true });

        const pc = new RTCPeerConnection({ iceServers: ICE_SERVERS });
        peerConnection = pc;

        // Publish our own tracks onto the connection.
        for (const track of localStream.value.getTracks()) {
            pc.addTrack(track, localStream.value);
        }

        // Show the other peer's stream once it arrives.
        pc.ontrack = (event) => {
            remoteStream.value = event.streams[0] ?? null;
        };

        // Forward every locally-gathered ICE candidate to the other peer.
        pc.onicecandidate = (event) => {
            if (event.candidate) {
                void postSignal('ice', { candidate: JSON.stringify(event.candidate) });
            }
        };
    }

    /** Interviewer: create the SDP offer and send it to the candidate. */
    async function sendOffer(): Promise<void> {
        const pc = peerConnection;
        if (!pc) {
            throw new Error('useWebRTC: call initConnection() before sendOffer().');
        }

        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);
        await postSignal('offer', { sdp: JSON.stringify(offer) });
    }

    /** Candidate: apply the interviewer's offer and send back an answer. */
    async function answerOffer(offer: RTCSessionDescriptionInit): Promise<void> {
        const pc = peerConnection;
        if (!pc) {
            throw new Error('useWebRTC: call initConnection() before answerOffer().');
        }

        await pc.setRemoteDescription(offer);
        await flushPendingCandidates();

        const answer = await pc.createAnswer();
        await pc.setLocalDescription(answer);
        await postSignal('answer', { sdp: JSON.stringify(answer) });
    }

    /** Interviewer: apply the candidate's answer. */
    async function acceptAnswer(answer: RTCSessionDescriptionInit): Promise<void> {
        const pc = peerConnection;
        if (!pc) {
            return;
        }

        await pc.setRemoteDescription(answer);
        await flushPendingCandidates();
    }

    /** Both sides: apply a remote ICE candidate (buffered until ready). */
    async function addRemoteIce(candidate: RTCIceCandidateInit): Promise<void> {
        if (!peerConnection?.remoteDescription) {
            pendingCandidates.push(candidate);

            return;
        }

        await peerConnection.addIceCandidate(candidate);
    }

    function toggleMic() {
        const stream = localStream.value;
        if (!stream) {
            return;
        }

        isMicEnabled.value = !isMicEnabled.value;
        stream.getAudioTracks().forEach((track) => {
            track.enabled = isMicEnabled.value;
        });
    }

    function toggleCamera() {
        const stream = localStream.value;
        if (!stream) {
            return;
        }

        isCameraEnabled.value = !isCameraEnabled.value;
        stream.getVideoTracks().forEach((track) => {
            track.enabled = isCameraEnabled.value;
        });
    }

    /** Stop local media and close the peer connection. Safe to call more than once. */
    function cleanup() {
        localStream.value?.getTracks().forEach((track) => track.stop());
        peerConnection?.close();
        peerConnection = null;
        localStream.value = null;
        remoteStream.value = null;
        pendingCandidates.length = 0;
    }

    // The composable owns its own teardown when the component goes away.
    onBeforeUnmount(cleanup);

    return {
        localStream,
        remoteStream,
        isMicEnabled,
        isCameraEnabled,
        initConnection,
        sendOffer,
        answerOffer,
        acceptAnswer,
        addRemoteIce,
        announceReady,
        toggleMic,
        toggleCamera,
        cleanup,
    };
}
