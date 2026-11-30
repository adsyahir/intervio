<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    room: { title: string; uuid: string };
}>();

// Layout handled by app.ts (returns null for Join/ pages)

const form = useForm({
    name: '',
});

function submit() {
    console.log('Submitting form with name:', form.name);
    form.post(`/join/${props.room.uuid}`);
}
</script>

<template>
    <Head title="Join Interview" />

    <div class="flex min-h-screen items-center justify-center bg-[#FDFDFC] p-4 dark:bg-[#0a0a0a]">
        <div class="w-full max-w-md">
            <div class="rounded-xl border border-sidebar-border/70 bg-white p-8 shadow-sm dark:border-sidebar-border dark:bg-[#161615]">
                <div class="mb-6 text-center"x>
                    <h1 class="text-xl font-semibold">{{ room.title }}</h1>
                    <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                        You've been invited to an interview. Enter your name to join.
                    </p>
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div class="space-y-2">
                        <label for="name" class="text-sm font-medium">Your Name</label>
                        <input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Enter your name"
                            class="w-full rounded-lg border border-sidebar-border/70 bg-transparent px-4 py-2.5 text-sm outline-none focus:border-neutral-500 dark:border-sidebar-border dark:focus:border-neutral-400"
                        />
                        <p v-if="form.errors.name" class="text-xs text-red-500">
                            {{ form.errors.name }}
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="form.processing || !form.name.trim()"
                        class="w-full rounded-lg bg-neutral-900 px-6 py-2.5 text-sm font-medium text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
                    >
                        {{ form.processing ? 'Joining...' : 'Join Room' }}
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
