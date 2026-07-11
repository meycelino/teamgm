<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { BellIcon, CheckIcon } from '@heroicons/vue/24/outline';
import { format, parseISO } from 'date-fns';

const props = defineProps<{
    notifications: any[];
}>();

function markRead(id: string) {
    router.post(route('notifications.mark-read', id), {}, { preserveScroll: true });
}

function markAllRead() {
    router.post(route('notifications.mark-all-read'), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Notifications" />
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center justify-between mb-6">
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Notifications</h1>
                <button
                    v-if="notifications.some(n => !n.read_at)"
                    @click="markAllRead"
                    class="flex items-center gap-1.5 px-3 py-1.5 text-sm text-indigo-600 border border-indigo-300 rounded-lg hover:bg-indigo-50 transition-colors"
                >
                    <CheckIcon class="w-4 h-4" /> Tandai semua sudah dibaca
                </button>
            </div>

            <div v-if="notifications.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
                <BellIcon class="w-16 h-16 mb-4" />
                <p class="text-lg font-medium text-gray-500">Tidak ada notifikasi</p>
            </div>

            <div v-else class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                <div
                    v-for="notif in notifications"
                    :key="notif.id"
                    :class="['flex items-start gap-4 p-4 transition-colors', !notif.read_at ? 'bg-indigo-50/50 dark:bg-indigo-900/10' : '']"
                >
                    <div :class="['w-2 h-2 mt-2 rounded-full flex-shrink-0', !notif.read_at ? 'bg-indigo-500' : 'bg-gray-300']" />
                    <div class="flex-1 min-w-0">
                        <p v-if="notif.data?.title" class="text-sm font-medium text-gray-900 dark:text-white">{{ notif.data.title }}</p>
                        <Link
                            v-if="notif.data?.url"
                            :href="notif.data.url"
                            class="mt-0.5 block text-sm text-gray-700 hover:text-indigo-600 dark:text-gray-300 dark:hover:text-indigo-400"
                            @click="!notif.read_at && markRead(notif.id)"
                        >
                            {{ notif.data?.message ?? 'Notification' }}
                        </Link>
                        <p v-else class="text-sm text-gray-900 dark:text-white">{{ notif.data?.message ?? notif.data?.title ?? 'Notification' }}</p>
                        <p class="text-xs text-gray-400 mt-1">{{ format(parseISO(notif.created_at), 'dd MMM yyyy · HH:mm') }}</p>
                    </div>
                    <button
                        v-if="!notif.read_at"
                        @click="markRead(notif.id)"
                        class="flex-shrink-0 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-400 hover:text-indigo-600 transition-colors"
                        title="Tandai sudah dibaca"
                    >
                        <CheckIcon class="w-4 h-4" />
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
