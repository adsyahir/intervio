<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { dashboard } from '@/routes';
import { create } from '@/routes/rooms';
import RoomStatusBadge from '@/components/RoomStatusBadge.vue';
import type { Room } from '@/types';
import { Plus } from 'lucide-vue-next';

defineProps<{
    rooms: Room[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Rooms', href: '/rooms' },
        ],
    },
});


function deleteRoom(uuid: string) {
    if (!confirm('Delete this room? This action cannot be undone.')) {
        return;
    }

    router.delete(`/rooms/${uuid}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Rooms" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-semibold">All Rooms</h1>
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    View and manage all your interview rooms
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
            <p class="text-neutral-500 dark:text-neutral-400">No rooms found.</p>
        </div>

        <div v-else class="overflow-hidden rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-sidebar-border/70 bg-neutral-50 dark:border-sidebar-border dark:bg-neutral-900">
                        <th class="px-4 py-3 text-left font-medium">Title</th>
                        <th class="px-4 py-3 text-left font-medium">Status</th>
                        <th class="px-4 py-3 text-left font-medium">Created</th>
                        <th class="px-4 py-3 text-right font-medium">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="room in rooms"
                        :key="room.id"
                        class="border-b border-sidebar-border/70 last:border-0 dark:border-sidebar-border"
                    >
                        <td class="px-4 py-3 font-medium">{{ room.title }}</td>
                        <td class="px-4 py-3">
                            <RoomStatusBadge :status="room.status" />
                        </td>
                        <td class="px-4 py-3 text-neutral-500 dark:text-neutral-400">
                            {{ new Date(room.created_at).toLocaleDateString() }}
                        </td>
                        <td class="px-4 py-3 text-right">
                            <button
                                type="button"
                                @click="deleteRoom(room.uuid)"
                                class="text-sm text-red-600 underline underline-offset-2 hover:text-red-700 dark:text-red-400 dark:hover:text-red-300"
                            >
                                Delete
                            </button>
                            <Link
                                :href="`/rooms/${room.uuid}`"
                                class="text-sm text-neutral-600 underline underline-offset-2 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white ml-5"
                            >
                                View
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
