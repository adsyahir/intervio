<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { useForm, } from '@inertiajs/vue3';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: dashboard() },
            { title: 'Create Room', href: '/rooms/create' },
        ],
    },
});

const form = useForm({
    title: '',
    scheduled_at: '',
});

// const submitProcessing = ref(false);

function submit() {
    try {
        form.post('/rooms');
    } catch (error) {
        console.error('Unexpected error:', error);
    }
    
}
</script>

<template>
    <Head title="Create Room" />

    <div class="mx-auto max-w-2xl p-4">
        <h1 class="mb-6 text-2xl font-semibold">Create Interview Room</h1>

        <form @submit.prevent="submit"  class="space-y-6">
            <div class="space-y-2">
                <label for="title" class="text-sm font-medium">Room Title</label>
                <input
                    id="title"
                    v-model="form.title"
                    type="text"
                    placeholder="e.g. Senior Frontend Developer Interview"
                    class="w-full rounded-lg border border-sidebar-border/70 bg-transparent px-4 py-2.5 text-sm outline-none focus:border-neutral-500 dark:border-sidebar-border dark:focus:border-neutral-400"
                />
                <p v-if="form.errors.title" class="text-xs text-red-500">
                    {{ form.errors.title }}
                </p>
            </div>

            <div class="space-y-2">
                <label for="scheduled_at" class="text-sm font-medium">
                    Scheduled Time
                    <span class="text-neutral-500 dark:text-neutral-400">(optional)</span>
                </label>
                <input
                    id="scheduled_at"
                    v-model="form.scheduled_at"
                    type="datetime-local"
                    class="w-full rounded-lg border border-sidebar-border/70 bg-transparent px-4 py-2.5 text-sm outline-none focus:border-neutral-500 dark:border-sidebar-border dark:focus:border-neutral-400"
                />
                <p v-if="form.errors.scheduled_at" class="text-xs text-red-500">
                    {{ form.errors.scheduled_at }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-lg bg-neutral-900 px-6 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
                >
                    {{ form.processing ? 'Creating...' : 'Create Room' }}
                </button>
            </div>
        </form>
    </div>
</template>
