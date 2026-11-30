<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';
import ChatBox from '@/components/ChatBox.vue';
import VideoPlayer from '@/components/VideoPlayer.vue';
import RoomStatusBadge from '@/components/RoomStatusBadge.vue';
import { useWebRTC } from '@/composables/useWebRTC';
import type { Room, Message } from '@/types';
import { Mic, MicOff, Camera, CameraOff } from 'lucide-vue-next';
import { useEchoPublic } from '@laravel/echo-vue';

const props = defineProps<{
    room: Room;
    participantName: string;
}>();

// Layout handled by app.ts (returns null for Join/ pages)

const messages = ref<Message[]>(props.room.messages ?? []);
const isCallActive = ref(props.room.status === 'active');
const callEnded = ref(props.room.status === 'ended');

// WebRTC — candidate side (the "answerer"). All the mechanics live in the composable.
const {
    localStream,
    remoteStream,
    isMicEnabled,
    isCameraEnabled,
    initConnection,
    answerOffer,
    addRemoteIce,
    announceReady,
    toggleMic,
    toggleCamera,
    cleanup,
} = useWebRTC(props.room.uuid);

// Get mic + camera, then announce readiness so the interviewer sends an offer.
// Announcing only after initConnection() guarantees the peer connection exists
// before any offer arrives.
onMounted(async () => {
    try {
        await initConnection();
        await announceReady();
    } catch (error) {
        console.error('Could not access camera/microphone:', error);
    }
});

// If the interviewer (re)appears, re-announce so it sends a fresh offer.
useEchoPublic<{ role: string }>(
    `room.${props.room.uuid}`,
    '.PeerReady',
    (e) => {
        if (e.role === 'interviewer') {
            void announceReady();
        }
    },
);

// WebRTC signaling from the interviewer.
useEchoPublic<{ sdp: string }>(
    `room.${props.room.uuid}`,
    '.WebRtcOffer',
    async (e) => {
        await answerOffer(JSON.parse(e.sdp));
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

// Call lifecycle.
useEchoPublic(
    `room.${props.room.uuid}`,
    '.CallStarted',
    () => {
        isCallActive.value = true;
    },
);

useEchoPublic(
    `room.${props.room.uuid}`,
    '.CallEnded',
    () => {
        isCallActive.value = false;
        callEnded.value = true;
        cleanup();
    },
);
</script>

<template>
    <Head :title="`${room.title} — Interview`" />

    <div class="flex min-h-screen bg-[#FDFDFC] dark:bg-[#0a0a0a]">
        <div v-if="callEnded" class="flex flex-1 items-center justify-center">
            <div class="text-center">
                <h2 class="text-lg font-semibold">Interview Ended</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Thank you for your participation.
                </p>
            </div>
        </div>

        <div v-else class="flex flex-1 flex-col">
            <header class="flex items-center justify-between border-b border-sidebar-border/70 px-6 py-3 dark:border-sidebar-border">
                <div class="flex items-center gap-3">
                    <h1 class="font-medium">{{ room.title }}</h1>
                    <RoomStatusBadge :status="room.status" />
                </div>
            </header>

            <div v-if="!isCallActive" class="flex flex-1 items-center justify-center">
                <div class="text-center">
                    <div class="mx-auto mb-4 h-16 w-16 animate-pulse rounded-full bg-neutral-200 dark:bg-neutral-700" />
                    <h2 class="text-lg font-medium">Waiting for interviewer...</h2>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                        You'll be connected automatically when the call starts.
                    </p>
                </div>
            </div>

            <div v-else class="flex flex-1 gap-4 p-4">
                <div class="flex flex-1 flex-col gap-4">
                    <div class="grid flex-1 grid-cols-2 gap-4">
                        <VideoPlayer
                            :stream="remoteStream"
                            label="Interviewer"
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

                    <div class="flex items-center justify-center gap-3">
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
                    </div>
                </div>

                <div class="w-80 shrink-0">
                    <ChatBox
                        :messages="messages"
                        :current-user="participantName"
                        :disabled="!isCallActive"
                        @send="sendMessage"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
