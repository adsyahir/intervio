import { ref } from 'vue';

export function useWebRTC() {
    const localStream = ref<MediaStream | null>(null);
    const remoteStream = ref<MediaStream | null>(null);
    const isMicEnabled = ref(true);
    const isCameraEnabled = ref(true);
    let pc: RTCPeerConnection | null = null;
    let onIceCandidate: ((candidate: RTCIceCandidate) => void) | null = null;

    async function init() {
        localStream.value = await navigator.mediaDevices.getUserMedia({
            video: true,
            audio: true,
        });

        pc = new RTCPeerConnection({
            iceServers: [
                { urls: 'stun:stun.l.google.com:19302' },
            ],
        });

        localStream.value.getTracks().forEach((track) => {
            pc?.addTrack(track, localStream.value!);
        });

        pc.ontrack = (e) => {
            remoteStream.value = e.streams[0];
        };

        pc.onicecandidate = (e) => {
            if (e.candidate && onIceCandidate) {
                onIceCandidate(e.candidate);
            }
        };
    }

    function setIceCandidateHandler(handler: (candidate: RTCIceCandidate) => void) {
        onIceCandidate = handler;
    }

    async function createOffer(): Promise<RTCSessionDescriptionInit> {
        if (!pc) {
            await init();
        }
        const offer = await pc!.createOffer();
        await pc!.setLocalDescription(offer);

        return offer;
    }

    async function handleOffer(offer: RTCSessionDescriptionInit): Promise<RTCSessionDescriptionInit> {
        await init();
        await pc!.setRemoteDescription(new RTCSessionDescription(offer));
        const answer = await pc!.createAnswer();
        await pc!.setLocalDescription(answer);

        return answer;
    }

    async function handleAnswer(answer: RTCSessionDescriptionInit) {
        await pc!.setRemoteDescription(new RTCSessionDescription(answer));
    }

    async function handleIce(candidate: RTCIceCandidate) {
        await pc!.addIceCandidate(new RTCIceCandidate(candidate));
    }

    function toggleMic() {
        if (localStream.value) {
            localStream.value.getAudioTracks().forEach((track) => {
                track.enabled = !track.enabled;
            });
            isMicEnabled.value = !isMicEnabled.value;
        }
    }

    function toggleCamera() {
        if (localStream.value) {
            localStream.value.getVideoTracks().forEach((track) => {
                track.enabled = !track.enabled;
            });
            isCameraEnabled.value = !isCameraEnabled.value;
        }
    }

    function cleanup() {
        localStream.value?.getTracks().forEach((track) => track.stop());
        pc?.close();
        pc = null;
        localStream.value = null;
        remoteStream.value = null;
    }

    return {
        localStream,
        remoteStream,
        isMicEnabled,
        isCameraEnabled,
        setIceCandidateHandler,
        createOffer,
        handleOffer,
        handleAnswer,
        handleIce,
        toggleMic,
        toggleCamera,
        cleanup,
    };
}
