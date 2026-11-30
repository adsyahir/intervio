<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import { dashboard } from '@/routes';
import ChatBox from '@/components/ChatBox.vue';
import VideoPlayer from '@/components/VideoPlayer.vue';
import RoomStatusBadge from '@/components/RoomStatusBadge.vue';
import { useWebRTC } from '@/composables/useWebRTC';
import type { Room, Message } from '@/types';
import { Copy, Phone, PhoneOff, Mic, MicOff, Camera, CameraOff } from 'lucide-vue-next';
import { useEchoPublic } from '@laravel/echo-vue';

const props = defineProps<{
    room: Room;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Room', href: '' },
        ],
    },
});

const messages = ref<Message[]>(props.room.messages ?? []);
const callActive = ref(props.room.status === 'active');
const callEnded = ref(props.room.status === 'ended');
const copySuccess = ref(false);

// WebRTC — interviewer side (the "offerer"). All the mechanics live in the composable.
const {
    localStream,
    remoteStream,
    isMicEnabled,
    isCameraEnabled,
    initConnection,
    sendOffer,
    acceptAnswer,
    addRemoteIce,
    announceReady,
    toggleMic,
    toggleCamera,
    cleanup,
} = useWebRTC(props.room.uuid);

/*
 * Negotiation is driven by the candidate announcing it is ready, not by the
 * Start Call click alone. The interviewer (re)sends an offer whenever:
 *   - the call is active, AND
 *   - the candidate has announced itself.
 * This survives late joins and page reloads, because the offer is re-sent
 * every time a candidate (re)appears.
 */
const candidateReady = ref(false);
let negotiating = false;

async function negotiate() {
    if (!callActive.value || !candidateReady.value || negotiating) {
        return;
    }

    negotiating = true;
    try {
        await initConnection();
        await sendOffer();
    } catch (error) {
        console.error('Negotiation failed:', error);
    } finally {
        negotiating = false;
    }
}

function startCall() {
    router.post(`/rooms/${props.room.uuid}/start`, {}, {
        preserveScroll: true,
        preserveState: true,

        onSuccess: () => {
            callActive.value = true;
            // Announce our presence so the candidate (re)sends PeerReady,
            // which is what triggers negotiate() — works no matter who
            // opened their page first.
            void announceReady();
        },
    });
}

function endCall() {
    router.post(`/rooms/${props.room.uuid}/end`, {}, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            callActive.value = false;
            callEnded.value = true;
            cleanup();
        },
    });
}

// Reload recovery: landing straight into an active call means the previous
// connection was lost — ask the candidate to re-announce so negotiation restarts.
onMounted(() => {
    if (callActive.value) {
        void announceReady();
    }
});

// The candidate announces it is connected and ready — (re)send an offer.
useEchoPublic<{ role: string }>(
    `room.${props.room.uuid}`,
    '.PeerReady',
    (e) => {
        if (e.role === 'candidate') {
            candidateReady.value = true;
            void negotiate();
        }
    },
);

// WebRTC signaling from the candidate.
useEchoPublic<{ sdp: string }>(
    `room.${props.room.uuid}`,
    '.WebRtcAnswer',
    async (e) => {
        await acceptAnswer(JSON.parse(e.sdp));
    },
);

useEchoPublic<{ candidate: string }>(
    `room.${props.room.uuid}`,
    '.IceCandidate',
    async (e) => {
        await addRemoteIce(JSON.parse(e.candidate));
    },
);

// Chat.
useEchoPublic<Message>(
    `room.${props.room.uuid}`,
    '.MessageSent',
    (e) => {
        messages.value.push(e);
    },
);

function sendMessage(body: string) {
    router.post(`/rooms/${props.room.uuid}/messages`, { body }, {
        preserveScroll: true,
        preserveState: true,
    });
}

const inviteLink = `${window.location.origin}/join/${props.room.uuid}`;

function copyLink() {
    navigator.clipboard.writeText(inviteLink);
    copySuccess.value = true;
    setTimeout(() => { copySuccess.value = false; }, 2000);
}
</script>

<template>
    <Head :title="room.title" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <h1 class="text-2xl font-semibold">{{ room.title }}</h1>
                <RoomStatusBadge :status="room.status" />
            </div>

            <div v-if="room.status !== 'ended'" class="flex items-center gap-2">
                <button
                    @click="copyLink"
                    class="inline-flex items-center gap-2 rounded-lg border border-sidebar-border/70 px-3 py-2 text-sm transition hover:border-neutral-400 dark:border-sidebar-border dark:hover:border-neutral-500"
                >
                    <Copy class="h-4 w-4" />
                    {{ copySuccess ? 'Copied!' : 'Copy Invite Link' }}
                </button>
            </div>
        </div>

        <div v-if="callEnded" class="flex flex-1 items-center justify-center">
            <div class="text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-neutral-100 dark:bg-neutral-800">
                    <PhoneOff class="h-8 w-8 text-neutral-400" />
                </div>
                <h2 class="text-lg font-medium">Call Ended</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    This interview has been completed.
                </p>
            </div>
        </div>

        <div v-else class="flex flex-1 gap-6">
            <div class="flex flex-1 flex-col gap-4">
                <div class="relative grid flex-1 grid-cols-2 gap-4">
                    <VideoPlayer
                        :stream="remoteStream"
                        label="Candidate"
                        class="min-h-[300px]"
                    />
                    <VideoPlayer
                        :stream="localStream"
                        :muted="true"
                        :mirrored="true"
                        label="You"
                        class="min-h-[300px]"
                    />
                </div>

                <div v-if="callActive" class="flex items-center justify-center gap-3">
                    <button
                        @click="toggleMic"
                        class="rounded-full p-3 transition"
                        :class="isMicEnabled ? 'bg-neutral-100 hover:bg-neutral-200 dark:bg-neutral-800 dark:hover:bg-neutral-700' : 'bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/30 dark:text-red-400'"
                    >
                        <Mic v-if="isMicEnabled" class="h-5 w-5" />
                        <MicOff v-else class="h-5 w-5" />
                    </button>
                    <button
                        @click="toggleCamera"
                        class="rounded-full p-3 transition"
                        :class="isCameraEnabled ? 'bg-neutral-100 hover:bg-neutral-200 dark:bg-neutral-800 dark:hover:bg-neutral-700' : 'bg-red-100 text-red-600 hover:bg-red-200 dark:bg-red-900/30 dark:text-red-400'"
                    >
                        <Camera v-if="isCameraEnabled" class="h-5 w-5" />
                        <CameraOff v-else class="h-5 w-5" />
                    </button>
                    <button
                        @click="endCall"
                        class="rounded-full bg-red-600 p-3 text-white transition hover:bg-red-700"
                    >
                        <PhoneOff class="h-5 w-5" />
                    </button>
                </div>

                <button
                    v-if="!callActive && !callEnded"
                    @click="startCall"
                    class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-6 py-3 text-sm font-medium text-white transition hover:bg-emerald-700"
                >
                    <Phone class="h-4 w-4" />
                    Start Call
                </button>
            </div>

            <div class="w-80 shrink-0">
                <ChatBox
                    :messages="messages"
                    :current-user="$page.props.auth.user.name"
                    :disabled="!callActive"
                    @send="sendMessage"
                />
            </div>
        </div>
    </div>
</template>
