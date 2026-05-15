<script setup lang="ts">
import { ref, nextTick, watch } from 'vue';
import type { Message } from '@/types';

const props = defineProps<{
    messages: Message[];
    currentUser: string;
    disabled?: boolean;
}>();

const emit = defineEmits<{
    send: [body: string];
}>();

const newMessage = ref('');
const messagesContainer = ref<HTMLElement | null>(null);

watch(
    () => props.messages.length,
    async () => {
        await nextTick();
        if (messagesContainer.value) {
            messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
        }
    },
);

function send() {
    const body = newMessage.value.trim();
    if (!body) {
        return;
    }
    emit('send', body);
    newMessage.value = '';
}
</script>

<template>
    <div class="flex h-full flex-col rounded-xl border border-sidebar-border/70 dark:border-sidebar-border">
        <div class="border-b border-sidebar-border/70 px-4 py-3 dark:border-sidebar-border">
            <h3 class="text-sm font-medium">Chat</h3>
        </div>

        <div
            ref="messagesContainer"
            class="flex-1 space-y-3 overflow-y-auto p-4"
        >
            <div
                v-for="message in messages"
                :key="message.id"
                class="flex flex-col"
                :class="message.sender_name === currentUser ? 'items-end' : 'items-start'"
            >
                <div
                    class="max-w-xs rounded-lg px-3 py-2 text-sm"
                    :class="
                        message.sender_name === currentUser
                            ? 'bg-neutral-900 text-white dark:bg-white dark:text-neutral-900'
                            : 'bg-neutral-100 text-neutral-900 dark:bg-neutral-800 dark:text-neutral-100'
                    "
                >
                    <p class="text-xs opacity-70">{{ message.sender_name }}</p>
                    <p>{{ message.body }}</p>
                </div>
            </div>
        </div>

        <div class="border-t border-sidebar-border/70 p-4 dark:border-sidebar-border">
            <form @submit.prevent="send" class="flex gap-2">
                <input
                    v-model="newMessage"
                    type="text"
                    placeholder="Type a message..."
                    :disabled="disabled"
                    class="flex-1 rounded-lg border border-sidebar-border/70 bg-transparent px-3 py-2 text-sm outline-none focus:border-neutral-500 dark:border-sidebar-border dark:focus:border-neutral-400"
                />
                <button
                    type="submit"
                    :disabled="disabled || !newMessage.trim()"
                    class="rounded-lg bg-neutral-900 px-4 py-2 text-sm text-white transition hover:bg-neutral-800 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-white dark:text-neutral-900 dark:hover:bg-neutral-200"
                >
                    Send
                </button>
            </form>
        </div>
    </div>
</template>
