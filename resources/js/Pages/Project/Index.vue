<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { PlusIcon, FolderIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    projects: any;
    workspaceId: number | null;
}>();

const statusBadge: Record<string, string> = {
    draft:      'bg-gray-100 text-gray-600',
    planning:   'bg-blue-100 text-blue-700',
    active:     'bg-emerald-100 text-emerald-700',
    on_hold:    'bg-amber-100 text-amber-700',
    completed:  'bg-indigo-100 text-indigo-700',
    cancelled:  'bg-red-100 text-red-700',
    archived:   'bg-gray-100 text-gray-500',
};
</script>

<template>
    <Head title="Projects" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Projects</h1>
            <Link
                :href="route('projects.create')"
                class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg"
            >
                <PlusIcon class="w-4 h-4" /> New Project
            </Link>
        </div>

        <div v-if="projects.data.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <FolderIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Belum ada project</p>
            <p class="text-sm mt-1">Buat project pertama Anda untuk memulai</p>
            <Link :href="route('projects.create')" class="mt-4 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg">
                + Buat Project
            </Link>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <Link
                v-for="project in projects.data"
                :key="project.id"
                :href="route('projects.show', project.id)"
                class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-md transition-shadow"
            >
                <div class="flex items-start justify-between mb-3">
                    <div class="flex items-center gap-3">
                        <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: project.cover_color || '#6366f1' }" />
                        <span class="font-semibold text-gray-900 dark:text-white text-sm">{{ project.name }}</span>
                    </div>
                    <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', statusBadge[project.status] ?? 'bg-gray-100 text-gray-600']">
                        {{ project.status.replace('_', ' ') }}
                    </span>
                </div>
                <p v-if="project.description" class="text-xs text-gray-500 mb-3 line-clamp-2">{{ project.description }}</p>
                <div class="flex items-center gap-2 mt-3">
                    <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-full" :style="{ width: `${project.progress}%` }" />
                    </div>
                    <span class="text-xs text-gray-400">{{ project.progress }}%</span>
                </div>
                <div class="flex items-center justify-between mt-3 text-xs text-gray-400">
                    <span>{{ project.tasks_count }} tasks</span>
                    <span v-if="project.end_date">Due {{ project.end_date }}</span>
                </div>
            </Link>
        </div>
    </AppLayout>
</template>
