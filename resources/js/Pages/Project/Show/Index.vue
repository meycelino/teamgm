<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    Squares2X2Icon,
    ListBulletIcon,
    DocumentTextIcon,
    BookmarkIcon,
    UsersIcon,
    ClockIcon,
    Cog6ToothIcon,
    EyeIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    project: any;
}>();

const activeTab = ref('board');

const tabs = [
    { key: 'overview',   label: 'Overview',   icon: EyeIcon },
    { key: 'board',      label: 'Board',      icon: Squares2X2Icon },
    { key: 'list',       label: 'List',       icon: ListBulletIcon },
    { key: 'documents',  label: 'Documents',  icon: DocumentTextIcon },
    { key: 'shortcuts',  label: 'Shortcuts',  icon: BookmarkIcon },
    { key: 'members',    label: 'Members',    icon: UsersIcon },
    { key: 'activity',   label: 'Activity',   icon: ClockIcon },
    { key: 'settings',   label: 'Settings',   icon: Cog6ToothIcon },
];

const statusColors: Record<string, string> = {
    draft:     'bg-gray-100 text-gray-600',
    planning:  'bg-blue-100 text-blue-700',
    active:    'bg-emerald-100 text-emerald-700',
    on_hold:   'bg-amber-100 text-amber-700',
    completed: 'bg-indigo-100 text-indigo-700',
    cancelled: 'bg-red-100 text-red-700',
    archived:  'bg-gray-100 text-gray-500',
};
</script>

<template>
    <Head :title="project.name" />
    <AppLayout>
        <!-- Project Header -->
        <div class="mb-6">
            <div class="flex items-start justify-between">
                <div class="flex items-center gap-4">
                    <div
                        class="w-10 h-10 rounded-xl flex-shrink-0"
                        :style="{ backgroundColor: project.cover_color || '#6366f1' }"
                    />
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ project.name }}</h1>
                            <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', statusColors[project.status] ?? 'bg-gray-100 text-gray-600']">
                                {{ project.status?.replace('_', ' ') }}
                            </span>
                        </div>
                        <p v-if="project.client_name" class="text-sm text-gray-500 mt-0.5">{{ project.client_name }}</p>
                    </div>
                </div>

                <!-- Progress -->
                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ project.progress }}%</p>
                        <p class="text-xs text-gray-400">Progress</p>
                    </div>
                    <div class="w-20 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-full" :style="{ width: `${project.progress}%` }" />
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="flex gap-1 mt-4 border-b border-gray-200 dark:border-gray-700 overflow-x-auto">
                <button
                    v-for="tab in tabs"
                    :key="tab.key"
                    @click="activeTab = tab.key"
                    :class="[
                        'flex items-center gap-1.5 px-3 py-2.5 text-sm font-medium whitespace-nowrap border-b-2 -mb-px transition-colors',
                        activeTab === tab.key
                            ? 'border-indigo-600 text-indigo-600'
                            : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'
                    ]"
                >
                    <component :is="tab.icon" class="w-4 h-4" />
                    {{ tab.label }}
                </button>
            </div>
        </div>

        <!-- Tab Content -->
        <div>
            <!-- Overview -->
            <div v-if="activeTab === 'overview'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                    <h3 class="font-semibold mb-3 text-gray-900 dark:text-white">Informasi Project</h3>
                    <dl class="space-y-3">
                        <div v-if="project.description">
                            <dt class="text-xs text-gray-500 uppercase tracking-wide">Deskripsi</dt>
                            <dd class="text-sm text-gray-700 dark:text-gray-300 mt-1">{{ project.description }}</dd>
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <dt class="text-xs text-gray-500">Tanggal Mulai</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ project.start_date ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Target Selesai</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ project.end_date ?? '—' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Prioritas</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white capitalize">{{ project.priority }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-gray-500">Manager</dt>
                                <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ project.manager?.name ?? '—' }}</dd>
                            </div>
                        </div>
                    </dl>
                </div>
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                    <h3 class="font-semibold mb-3 text-gray-900 dark:text-white">Members</h3>
                    <div class="space-y-2">
                        <div v-for="member in project.members?.slice(0,8)" :key="member.id" class="flex items-center gap-2">
                            <img :src="member.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(member.name)}&background=6366f1&color=fff`" :alt="member.name" class="w-7 h-7 rounded-full" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ member.name }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Board placeholder -->
            <div v-if="activeTab === 'board'" class="text-center py-20 text-gray-400">
                <p class="text-lg font-medium">Kanban Board</p>
                <p class="text-sm mt-1">Sedang dalam pengembangan</p>
            </div>

            <!-- Other tabs placeholder -->
            <div v-if="!['overview','board'].includes(activeTab)" class="text-center py-20 text-gray-400">
                <p class="text-lg font-medium capitalize">{{ activeTab }}</p>
                <p class="text-sm mt-1">Sedang dalam pengembangan</p>
            </div>
        </div>
    </AppLayout>
</template>
