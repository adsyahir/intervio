<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { create } from '@/routes/rooms';
import RoomStatusBadge from '@/components/RoomStatusBadge.vue';
import type { Room } from '@/types';
import { Video, Plus } from 'lucide-vue-next';

defineProps<{
    rooms: Room[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">Dashboard</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Manage your interview rooms
                </p>
            </div>
            <Link
                :href="create()"
                class="inline-flex items-center gap-2 rounded-lg bg-neutral-900 px-4 py-2 text-sm font-medium text-white transition hover:bg-neutral-800 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
            >
                <Plus class="h-4 w-4" />
                New Room
            </Link>
        </div>

        <div v-if="rooms.length === 0" class="flex flex-1 items-center justify-center">
            <div class="text-center">
                <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-full bg-neutral-100 dark:bg-neutral-800">
                    <Video class="h-8 w-8 text-neutral-400" />
                </div>
                <h2 class="text-lg font-medium">No rooms yet</h2>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Create your first interview room to get started.
                </p>
            </div>
        </div>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <Link
                v-for="room in rooms"
                :key="room.id"
                :href="`/rooms/${room.uuid}`"
                class="rounded-xl border border-sidebar-border/70 p-5 transition hover:border-neutral-400 dark:border-sidebar-border dark:hover:border-neutral-500"
            >
                <div class="flex items-start justify-between gap-2">
                    <h3 class="font-medium">{{ room.title }}</h3>
                    <RoomStatusBadge :status="room.status" />
                </div>
                <p class="mt-2 text-xs text-neutral-500 dark:text-neutral-400">
                    {{ room.scheduled_at ? `Scheduled: ${new Date(room.scheduled_at).toLocaleString()}` : 'No schedule' }}
                </p>
            </Link>
        </div>
    </div>
</template>
