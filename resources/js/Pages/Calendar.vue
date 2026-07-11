<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { ChevronLeftIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';
import {
    startOfMonth, endOfMonth, eachDayOfInterval, isSameDay, isSameMonth,
    addMonths, subMonths, format, parseISO, startOfWeek, endOfWeek,
} from 'date-fns';

const props = defineProps<{
    tasks: any[];
    year: number;
    month: number;
}>();

const currentDate = ref(new Date(props.year, props.month - 1, 1));

const days = computed(() => {
    const start = startOfWeek(startOfMonth(currentDate.value), { weekStartsOn: 1 });
    const end = endOfWeek(endOfMonth(currentDate.value), { weekStartsOn: 1 });
    return eachDayOfInterval({ start, end });
});

function tasksOnDay(day: Date) {
    return props.tasks.filter((t) => t.due_date && isSameDay(parseISO(t.due_date), day));
}

function navigate(dir: 1 | -1) {
    const next = dir === 1 ? addMonths(currentDate.value, 1) : subMonths(currentDate.value, 1);
    currentDate.value = next;
    router.get(route('calendar'), { year: format(next, 'yyyy'), month: format(next, 'M') }, { preserveState: true, replace: true });
}

const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const priorityColors: Record<string, string> = {
    urgent: 'bg-red-500',
    high:   'bg-orange-400',
    medium: 'bg-blue-400',
    low:    'bg-gray-300',
};
</script>

<template>
    <Head title="Calendar" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ format(currentDate, 'MMMM yyyy') }}
            </h1>
            <div class="flex items-center gap-2">
                <button @click="navigate(-1)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <ChevronLeftIcon class="w-5 h-5 text-gray-600 dark:text-gray-300" />
                </button>
                <button @click="navigate(1)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <ChevronRightIcon class="w-5 h-5 text-gray-600 dark:text-gray-300" />
                </button>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <!-- Header -->
            <div class="grid grid-cols-7 border-b border-gray-200 dark:border-gray-700">
                <div v-for="d in weekdays" :key="d" class="py-2 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                    {{ d }}
                </div>
            </div>

            <!-- Days -->
            <div class="grid grid-cols-7">
                <div
                    v-for="day in days"
                    :key="day.toISOString()"
                    :class="[
                        'min-h-[100px] p-2 border-b border-r border-gray-100 dark:border-gray-700/50',
                        !isSameMonth(day, currentDate) ? 'bg-gray-50 dark:bg-gray-850' : '',
                    ]"
                >
                    <p :class="[
                        'text-xs font-medium w-6 h-6 flex items-center justify-center rounded-full',
                        isSameDay(day, new Date()) ? 'bg-indigo-600 text-white' : (isSameMonth(day, currentDate) ? 'text-gray-900 dark:text-white' : 'text-gray-400'),
                    ]">{{ format(day, 'd') }}</p>
                    <div class="mt-1 space-y-0.5">
                        <div
                            v-for="task in tasksOnDay(day).slice(0, 3)"
                            :key="task.id"
                            class="flex items-center gap-1 group cursor-pointer"
                            @click="$inertia.visit(route('tasks.show', task.id))"
                        >
                            <div :class="['w-1.5 h-1.5 rounded-full flex-shrink-0', priorityColors[task.priority] ?? 'bg-gray-300']" />
                            <p class="text-xs text-gray-700 dark:text-gray-300 truncate group-hover:text-indigo-600 transition-colors">{{ task.title }}</p>
                        </div>
                        <p v-if="tasksOnDay(day).length > 3" class="text-xs text-gray-400">+{{ tasksOnDay(day).length - 3 }} lagi</p>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
