<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { CheckCircleIcon, ExclamationTriangleIcon, ClockIcon, FunnelIcon } from '@heroicons/vue/24/outline';
import { format, parseISO, isPast, isToday } from 'date-fns';

const props = defineProps<{
    tasks: any;
}>();

const filterStatus = ref('all');
const filterPriority = ref('all');

const statusColors: Record<string, string> = {
    backlog:     'bg-gray-100 text-gray-600',
    todo:        'bg-blue-100 text-blue-700',
    in_progress: 'bg-amber-100 text-amber-700',
    review:      'bg-purple-100 text-purple-700',
    done:        'bg-emerald-100 text-emerald-700',
    cancelled:   'bg-red-100 text-red-700',
};

const priorityColors: Record<string, string> = {
    urgent: 'text-red-600',
    high:   'text-orange-500',
    medium: 'text-blue-500',
    low:    'text-gray-400',
};

const filtered = computed(() =>
    props.tasks.data.filter((t: any) => {
        if (filterStatus.value !== 'all' && t.status !== filterStatus.value) return false;
        if (filterPriority.value !== 'all' && t.priority !== filterPriority.value) return false;
        return true;
    })
);

function dueLabel(task: any) {
    if (!task.due_date) return null;
    const d = parseISO(task.due_date);
    if (isToday(d)) return { label: 'Hari ini', cls: 'bg-amber-100 text-amber-700' };
    if (isPast(d) && task.status !== 'done') return { label: 'Overdue', cls: 'bg-red-100 text-red-600' };
    return { label: format(d, 'dd MMM'), cls: 'bg-gray-100 text-gray-600' };
}
</script>

<template>
    <Head title="My Tasks" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">My Tasks</h1>
            <div class="flex items-center gap-2">
                <FunnelIcon class="w-4 h-4 text-gray-400" />
                <select v-model="filterStatus" class="text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-indigo-500">
                    <option value="all">Semua Status</option>
                    <option value="backlog">Backlog</option>
                    <option value="todo">To Do</option>
                    <option value="in_progress">In Progress</option>
                    <option value="review">Review</option>
                    <option value="done">Done</option>
                </select>
                <select v-model="filterPriority" class="text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-2 py-1.5 dark:bg-gray-700 dark:text-white focus:ring-2 focus:ring-indigo-500">
                    <option value="all">Semua Prioritas</option>
                    <option value="urgent">Urgent</option>
                    <option value="high">High</option>
                    <option value="medium">Medium</option>
                    <option value="low">Low</option>
                </select>
            </div>
        </div>

        <div v-if="filtered.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <CheckCircleIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Tidak ada task</p>
        </div>

        <div v-else class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div
                v-for="task in filtered"
                :key="task.id"
                class="flex items-start gap-3 px-4 py-3.5 hover:bg-gray-50 dark:hover:bg-gray-750 transition-colors"
            >
                <!-- Priority dot -->
                <div class="mt-1 flex-shrink-0">
                    <div :class="['w-2 h-2 rounded-full', {
                        'bg-red-500': task.priority === 'urgent',
                        'bg-orange-400': task.priority === 'high',
                        'bg-blue-400': task.priority === 'medium',
                        'bg-gray-300': task.priority === 'low',
                    }]" />
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <Link :href="route('tasks.show', task.id)" class="text-sm font-medium text-gray-900 dark:text-white hover:text-indigo-600 transition-colors">
                            {{ task.title }}
                        </Link>
                        <span :class="['text-xs px-1.5 py-0.5 rounded', statusColors[task.status] ?? 'bg-gray-100 text-gray-600']">
                            {{ task.status.replace('_', ' ') }}
                        </span>
                        <span v-if="dueLabel(task)" :class="['text-xs px-1.5 py-0.5 rounded', dueLabel(task)!.cls]">
                            {{ dueLabel(task)!.label }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2 mt-1 text-xs text-gray-400">
                        <Link v-if="task.project" :href="route('projects.show', task.project.id)" class="hover:text-indigo-500">
                            {{ task.project.name }}
                        </Link>
                        <span v-if="task.board_column">· {{ task.board_column.name }}</span>
                    </div>
                </div>

                <div v-if="task.due_date" class="flex-shrink-0 text-xs text-gray-400">
                    <ClockIcon class="w-3.5 h-3.5 inline mr-0.5" />
                    {{ format(parseISO(task.due_date), 'dd MMM') }}
                </div>
            </div>
        </div>
    </AppLayout>
</template>
