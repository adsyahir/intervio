<script setup lang="ts">
defineProps<{
    status: 'waiting' | 'active' | 'ended';
}>();
</script>

<template>
    <span
        class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-medium"
        :class="{
            'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400': status === 'waiting',
            'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400': status === 'active',
            'bg-neutral-100 text-neutral-600 dark:bg-neutral-800 dark:text-neutral-400': status === 'ended',
        }"
    >
        <span
            class="h-1.5 w-1.5 rounded-full"
            :class="{
                'bg-amber-500': status === 'waiting',
                'bg-emerald-500': status === 'active',
                'bg-neutral-400': status === 'ended',
            }"
        />
        {{ status.charAt(0).toUpperCase() + status.slice(1) }}
    </span>
</template>
