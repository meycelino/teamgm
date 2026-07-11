<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head } from '@inertiajs/vue3';
import { UsersIcon } from '@heroicons/vue/24/outline';
import { format, parseISO } from 'date-fns';

const props = defineProps<{
    members: any[];
}>();

const roleColors: Record<string, string> = {
    owner:  'bg-purple-100 text-purple-700',
    admin:  'bg-blue-100 text-blue-700',
    member: 'bg-gray-100 text-gray-600',
    viewer: 'bg-green-100 text-green-700',
};
</script>

<template>
    <Head title="Team" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Team</h1>
            <span class="text-sm text-gray-500">{{ members.length }} anggota</span>
        </div>

        <div v-if="members.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <UsersIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Belum ada anggota</p>
        </div>

        <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
            <div
                v-for="member in members"
                :key="member.id"
                class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 flex flex-col items-center text-center"
            >
                <img
                    :src="member.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(member.name)}&background=6366f1&color=fff`"
                    :alt="member.name"
                    class="w-14 h-14 rounded-full mb-3"
                />
                <h3 class="font-semibold text-gray-900 dark:text-white text-sm">{{ member.name }}</h3>
                <p class="text-xs text-gray-500 mt-0.5">{{ member.email }}</p>
                <span :class="['mt-2 text-xs px-2.5 py-0.5 rounded-full font-medium', roleColors[member.pivot?.role ?? 'member'] ?? 'bg-gray-100 text-gray-600']">
                    {{ member.pivot?.role ?? 'member' }}
                </span>
                <p v-if="member.pivot?.joined_at" class="text-xs text-gray-400 mt-2">
                    Bergabung {{ format(parseISO(member.pivot.joined_at), 'MMM yyyy') }}
                </p>
            </div>
        </div>
    </AppLayout>
</template>
