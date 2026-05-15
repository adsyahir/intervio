<script setup lang="ts">
import { ref, onMounted, watch } from 'vue';

const props = defineProps<{
    stream: MediaStream | null;
    muted?: boolean;
    mirrored?: boolean;
    label?: string;
}>();

const videoRef = ref<HTMLVideoElement | null>(null);

function attachStream() {
    if (videoRef.value && props.stream) {
        videoRef.value.srcObject = props.stream;
    }
}

onMounted(attachStream);

watch(() => props.stream, attachStream);
</script>

<template>
    <div
        class="relative overflow-hidden rounded-xl bg-neutral-950"
    >
        <video
            ref="videoRef"
            autoplay
            playsinline
            :muted="muted"
            :class="mirrored ? '-scale-x-100' : ''"
            class="h-full w-full object-cover"
        />
        <div
            v-if="!stream"
            class="absolute inset-0 flex items-center justify-center"
        >
            <div class="h-16 w-16 rounded-full bg-neutral-800" />
        </div>
        <div
            v-if="label"
            class="absolute bottom-3 left-3 rounded-md bg-black/60 px-2 py-1 text-xs text-white"
        >
            {{ label }}
        </div>
    </div>
</template>
