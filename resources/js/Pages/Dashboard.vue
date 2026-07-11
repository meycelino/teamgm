<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import {
    ExclamationTriangleIcon,
    ClockIcon,
    CheckCircleIcon,
    FolderIcon,
    PlusIcon,
    ArrowRightIcon,
    BookmarkIcon,
    ChatBubbleBottomCenterTextIcon,
} from '@heroicons/vue/24/outline';
import { format, isToday, isPast, parseISO } from 'date-fns';

const props = defineProps<{
    myTasks: any[];
    overdueTasks: number;
    todayTasks: number;
    activeProjects: any[];
    quickShortcuts: any[];
    recentActivities: any[];
    activeQuotes?: any[];
    currentQuoteIndex?: number;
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

const shortcutGroups = computed(() => {
    const grouped = new Map<string, any[]>();

    props.quickShortcuts.forEach((shortcut) => {
        const key = shortcut.category || 'Other';
        if (!grouped.has(key)) grouped.set(key, []);
        grouped.get(key)!.push(shortcut);
    });

    return Array.from(grouped.entries()).map(([category, shortcuts]) => ({
        category,
        shortcuts,
    }));
});

const currentQuoteIndex = ref(props.currentQuoteIndex ?? 0);

watch(() => props.currentQuoteIndex, (next) => {
    currentQuoteIndex.value = next ?? 0;
});

watch(() => props.activeQuotes, (quotes) => {
    if (!quotes?.length) {
        currentQuoteIndex.value = 0;
    } else if (currentQuoteIndex.value >= quotes.length) {
        currentQuoteIndex.value = 0;
    }
}, { deep: true });

const currentQuote = computed(() => {
    if (!props.activeQuotes?.length) return null;
    return props.activeQuotes[currentQuoteIndex.value] ?? props.activeQuotes[0];
});

function nextQuote() {
    if (!props.activeQuotes?.length) return;
    currentQuoteIndex.value = (currentQuoteIndex.value + 1) % props.activeQuotes.length;
}
</script>

<template>
    <Head title="Dashboard" />
    <AppLayout>
        <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Dashboard</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ format(new Date(), 'EEEE, d MMMM yyyy') }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Link :href="route('projects.create')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                    <PlusIcon class="w-4 h-4" />
                    Project
                </Link>
                <Link :href="route('tasks.create')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-300">
                    <PlusIcon class="w-4 h-4" />
                    Task
                </Link>
                <Link :href="route('shortcuts.create')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-300">
                    <PlusIcon class="w-4 h-4" />
                    Shortcut
                </Link>
                <Link :href="route('calendar')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-300">
                    <ClockIcon class="w-4 h-4" />
                    Calendar
                </Link>
            </div>
        </div>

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

        <section class="mb-6 overflow-hidden rounded-2xl border border-amber-200 bg-gradient-to-r from-amber-50 via-orange-50 to-rose-50">
            <div class="flex flex-col gap-4 p-5 md:flex-row md:items-start md:justify-between">
                <div class="flex items-start gap-3">
                    <div class="rounded-xl bg-white/80 p-2 text-amber-600 shadow-sm">
                        <ChatBubbleBottomCenterTextIcon class="h-5 w-5" />
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.2em] text-amber-700">Quote</p>
                        <p v-if="currentQuote" class="mt-2 max-w-3xl text-base font-medium leading-7 text-gray-900">
                            "{{ currentQuote.content }}"
                        </p>
                        <p v-else class="mt-2 text-sm text-gray-500">
                            Belum ada quote aktif.
                        </p>
                        <p v-if="currentQuote?.author" class="mt-3 text-sm text-gray-600">
                            - {{ currentQuote.author }}
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 self-start">
                    <button
                        v-if="(activeQuotes?.length ?? 0) > 1"
                        type="button"
                        class="inline-flex items-center gap-2 rounded-lg bg-white/80 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-white"
                        @click="nextQuote"
                    >
                        Next Quote
                        <ArrowRightIcon class="h-4 w-4" />
                    </button>

                    <Link
                        v-if="$page.props.auth.user?.can_manage_quotes"
                        :href="route('quotes.index')"
                        class="inline-flex items-center gap-2 rounded-lg bg-white/80 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-white"
                    >
                        Kelola Quote
                        <ArrowRightIcon class="h-4 w-4" />
                    </Link>
                </div>
            </div>
        </section>

        <section class="mb-6">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-semibold text-gray-900 dark:text-white">Shortcut per Kategori</h2>
                <Link :href="route('shortcuts.index')" class="text-xs text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                    Kelola <ArrowRightIcon class="w-3 h-3" />
                </Link>
            </div>

            <div v-if="shortcutGroups.length === 0" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 text-sm text-gray-500">
                Belum ada shortcut aktif.
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                <div v-for="group in shortcutGroups" :key="group.category" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
                    <div class="flex items-center justify-between mb-3">
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-white">{{ group.category }}</h3>
                        <span class="text-xs text-gray-400">{{ group.shortcuts.length }}</span>
                    </div>
                    <div class="space-y-2">
                        <a
                            v-for="shortcut in group.shortcuts.slice(0, 4)"
                            :key="shortcut.id"
                            :href="shortcut.url"
                            :target="shortcut.target ?? '_blank'"
                            rel="noopener noreferrer"
                            class="flex items-center gap-3 rounded-lg border border-gray-100 dark:border-gray-700 px-3 py-2 hover:border-indigo-300 transition-colors"
                        >
                            <span v-if="shortcut.icon" class="text-lg leading-none" :style="{ color: shortcut.color }">{{ shortcut.icon }}</span>
                            <BookmarkIcon v-else class="w-4 h-4 flex-shrink-0" :style="{ color: shortcut.color || '#6366f1' }" />
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ shortcut.name }}</p>
                                <p class="text-[11px] text-gray-400 truncate">{{ shortcut.description || shortcut.url }}</p>
                            </div>
                            <span v-if="shortcut.is_favorite" class="text-xs text-amber-500">★</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
            <section class="xl:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Task Aktif</h2>
                    <Link :href="route('my-tasks')" class="text-xs text-indigo-600 hover:text-indigo-700 flex items-center gap-1">
                        View all <ArrowRightIcon class="w-3 h-3" />
                    </Link>
                </div>

                <div v-if="myTasks.length === 0" class="flex flex-col items-center justify-center py-12 text-gray-400">
                    <CheckCircleIcon class="w-10 h-10 mb-2" />
                    <p class="text-sm">Tidak ada task aktif</p>
                </div>

                <ul v-else class="divide-y divide-gray-50 dark:divide-gray-700">
                    <li v-for="task in myTasks" :key="task.id" class="flex items-start gap-3 px-5 py-3.5 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <Link :href="route('tasks.show', task.id)" class="text-sm font-medium text-gray-900 dark:text-white hover:text-indigo-600 truncate">
                                    {{ task.title }}
                                </Link>
                                <span v-if="taskDueStatus(task) === 'overdue'" class="px-1.5 py-0.5 text-xs bg-red-100 text-red-600 rounded">Overdue</span>
                                <span v-else-if="taskDueStatus(task) === 'today'" class="px-1.5 py-0.5 text-xs bg-amber-100 text-amber-600 rounded">Today</span>
                            </div>
                            <div class="flex items-center gap-2 mt-1 flex-wrap">
                                <span v-if="task.project" class="text-xs text-gray-400">{{ task.project.name }}</span>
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
            </section>

            <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Project Aktif</h2>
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
                    <li v-for="project in activeProjects" :key="project.id" class="px-5 py-3.5">
                        <Link :href="route('projects.show', project.id)" class="block hover:opacity-80 transition-opacity">
                            <div class="flex items-center gap-2.5 mb-2">
                                <div class="w-3 h-3 rounded-full flex-shrink-0" :style="{ backgroundColor: project.cover_color || '#6366f1' }" />
                                <span class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ project.name }}</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-500 rounded-full transition-all" :style="{ width: `${project.progress}%` }" />
                                </div>
                                <span class="text-xs text-gray-400 flex-shrink-0">{{ project.progress }}%</span>
                            </div>
                        </Link>
                    </li>
                </ul>
            </section>
        </div>

        <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 mb-6">
            <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 class="font-semibold text-gray-900 dark:text-white">Aktivitas Terbaru</h2>
                <span class="text-xs text-gray-400">{{ recentActivities.length }} item</span>
            </div>

            <div v-if="recentActivities.length === 0" class="px-5 py-10 text-sm text-gray-500">
                Belum ada aktivitas.
            </div>

            <ul v-else class="divide-y divide-gray-50 dark:divide-gray-700">
                <li v-for="activity in recentActivities" :key="activity.id" class="px-5 py-3.5">
                    <div class="flex items-start gap-3">
                        <div class="w-2.5 h-2.5 rounded-full bg-indigo-500 mt-2 flex-shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-gray-900 dark:text-white">
                                {{ activity.description ?? activity.event ?? 'Aktivitas' }}
                            </p>
                            <p class="text-xs text-gray-400 mt-1">
                                {{ activity.causer?.name ?? 'System' }} · {{ format(parseISO(activity.created_at), 'dd MMM yyyy HH:mm') }}
                            </p>
                        </div>
                    </div>
                </li>
            </ul>
        </section>
    </AppLayout>
</template>
