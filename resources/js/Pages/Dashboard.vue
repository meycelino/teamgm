<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    ExclamationTriangleIcon,
    ClockIcon,
    CheckCircleIcon,
    FolderIcon,
    PlusIcon,
    ArrowRightIcon,
} from '@heroicons/vue/24/outline';
import { format, isToday, isPast, parseISO } from 'date-fns';

const props = defineProps<{
    myTasks: any[];
    overdueTasks: number;
    todayTasks: number;
    activeProjects: any[];
    recentActivities: any[];
}>();

const statusColors: Record<string, string> = {
    backlog:     'bg-gray-100 text-gray-600',
    todo:        'bg-blue-100 text-blue-700',
    in_progress: 'bg-amber-100 text-amber-700',
    review:      'bg-purple-100 text-purple-700',
    done:        'bg-emerald-100 text-emerald-700',
    cancelled:   'bg-red-100 text-red-700',
};

const taskDueStatus = (task: any) => {
    if (!task.due_date) return null;
    const due = parseISO(task.due_date);
    if (isPast(due) && task.status !== 'done') return 'overdue';
    if (isToday(due)) return 'today';
    return null;
};
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <!-- Header -->
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ format(new Date(), 'EEEE, d MMMM yyyy') }}
                </p>
            </div>
            <Link
                :href="route('projects.create')"
                class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors"
            >
                <PlusIcon class="w-4 h-4" />
                New Project
            </Link>
        </div>

        <!-- Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">My Tasks</span>
                    <ClockIcon class="w-5 h-5 text-indigo-500" />
                </div>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ myTasks.length }}</p>
                <p class="text-xs text-gray-400 mt-1">Active tasks</p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Due Today</span>
                    <ClockIcon class="w-5 h-5 text-amber-500" />
                </div>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ todayTasks }}</p>
                <p class="text-xs text-gray-400 mt-1">Need attention</p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Overdue</span>
                    <ExclamationTriangleIcon class="w-5 h-5 text-red-500" />
                </div>
                <p class="text-3xl font-bold text-red-600">{{ overdueTasks }}</p>
                <p class="text-xs text-gray-400 mt-1">Terlambat</p>
            </div>

            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Projects</span>
                    <FolderIcon class="w-5 h-5 text-emerald-500" />
                </div>
                <p class="text-3xl font-bold text-gray-900 dark:text-white">{{ activeProjects.length }}</p>
                <p class="text-xs text-gray-400 mt-1">Active projects</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- My Tasks -->
            <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">My Tasks</h2>
                    <Link :href="route('my-tasks')" class="text-xs text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                        View all <ArrowRightIcon class="w-3 h-3" />
                    </Link>
                </div>

                <div v-if="myTasks.length === 0" class="flex flex-col items-center justify-center py-12 text-gray-400">
                    <CheckCircleIcon class="w-10 h-10 mb-2" />
                    <p class="text-sm">Tidak ada task aktif</p>
                </div>

                <ul v-else class="divide-y divide-gray-50 dark:divide-gray-700">
                    <li
                        v-for="task in myTasks"
                        :key="task.id"
                        class="flex items-start gap-3 px-5 py-3.5 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors"
                    >
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <Link
                                    :href="route('tasks.show', task.id)"
                                    class="text-sm font-medium text-gray-900 dark:text-white hover:text-indigo-600 truncate"
                                >
                                    {{ task.title }}
                                </Link>
                                <span
                                    v-if="taskDueStatus(task) === 'overdue'"
                                    class="px-1.5 py-0.5 text-xs bg-red-100 text-red-600 rounded"
                                >Overdue</span>
                                <span
                                    v-else-if="taskDueStatus(task) === 'today'"
                                    class="px-1.5 py-0.5 text-xs bg-amber-100 text-amber-600 rounded"
                                >Today</span>
                            </div>
                            <div class="flex items-center gap-2 mt-1">
                                <span
                                    v-if="task.project"
                                    class="text-xs text-gray-400"
                                >{{ task.project.name }}</span>
                                <span class="text-gray-300">·</span>
                                <span :class="['text-xs px-1.5 py-0.5 rounded', statusColors[task.status] ?? 'bg-gray-100 text-gray-600']">
                                    {{ task.status.replace('_', ' ') }}
                                </span>
                            </div>
                        </div>
                        <div v-if="task.due_date" class="text-xs text-gray-400 flex-shrink-0">
                            {{ format(parseISO(task.due_date), 'dd MMM') }}
                        </div>
                    </li>
                </ul>
            </div>

            <!-- Active Projects -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Active Projects</h2>
                    <Link :href="route('projects.index')" class="text-xs text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                        View all <ArrowRightIcon class="w-3 h-3" />
                    </Link>
                </div>

                <div v-if="activeProjects.length === 0" class="flex flex-col items-center justify-center py-12 text-gray-400">
                    <FolderIcon class="w-10 h-10 mb-2" />
                    <p class="text-sm">Belum ada project aktif</p>
                    <Link :href="route('projects.create')" class="mt-3 text-xs text-indigo-600 hover:text-indigo-700">
                        + Buat project pertama
                    </Link>
                </div>

                <ul v-else class="divide-y divide-gray-50 dark:divide-gray-700">
                    <li
                        v-for="project in activeProjects"
                        :key="project.id"
                        class="px-5 py-3.5"
                    >
                        <Link :href="route('projects.show', project.id)" class="block hover:opacity-80 transition-opacity">
                            <div class="flex items-center gap-2.5 mb-2">
                                <div
                                    class="w-3 h-3 rounded-full flex-shrink-0"
                                    :style="{ backgroundColor: project.cover_color || '#6366f1' }"
                                />
                                <span class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ project.name }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                    <div
                                        class="h-full bg-indigo-500 rounded-full transition-all"
                                        :style="{ width: `${project.progress}%` }"
                                    />
                                </div>
                                <span class="text-xs text-gray-400 flex-shrink-0">{{ project.progress }}%</span>
                            </div>
                        </Link>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
