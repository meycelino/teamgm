<script setup lang="ts">
import Modal from '@/Components/Modal.vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import {
    Squares2X2Icon,
    ListBulletIcon,
    DocumentTextIcon,
    BookmarkIcon,
    UsersIcon,
    ClockIcon,
    Cog6ToothIcon,
    EyeIcon,
    PlusIcon,
    CalendarDaysIcon,
    ExclamationTriangleIcon,
} from '@heroicons/vue/24/outline';
import { format, isPast, isToday, parseISO } from 'date-fns';

const props = defineProps<{
    project: any;
    workspaceMembers: any[];
    activities: any[];
}>();

const activeTab = ref('board');
const selectedBoardId = ref<number | null>(props.project.boards?.[0]?.id ?? null);
const creatingColumnId = ref<number | null>(null);
const confirmingDeleteProject = ref(false);
const deletingProject = ref(false);
const expandedDescriptions = ref<Record<number, boolean>>({});

const taskForm = ref({
    title: '',
    priority: 'medium',
    assigned_to: null as number | null,
    due_date: '',
});

const tabs = [
    { key: 'overview', label: 'Overview', icon: EyeIcon },
    { key: 'board', label: 'Board', icon: Squares2X2Icon },
    { key: 'list', label: 'List', icon: ListBulletIcon },
    { key: 'documents', label: 'Documents', icon: DocumentTextIcon },
    { key: 'shortcuts', label: 'Shortcuts', icon: BookmarkIcon },
    { key: 'members', label: 'Members', icon: UsersIcon },
    { key: 'activity', label: 'Activity', icon: ClockIcon },
    { key: 'settings', label: 'Settings', icon: Cog6ToothIcon },
];

const statusColors: Record<string, string> = {
    draft: 'bg-gray-100 text-gray-600',
    planning: 'bg-blue-100 text-blue-700',
    active: 'bg-emerald-100 text-emerald-700',
    on_hold: 'bg-amber-100 text-amber-700',
    completed: 'bg-indigo-100 text-indigo-700',
    cancelled: 'bg-red-100 text-red-700',
    archived: 'bg-gray-100 text-gray-500',
};

const priorityClasses: Record<string, string> = {
    urgent: 'bg-red-100 text-red-700',
    high: 'bg-orange-100 text-orange-700',
    medium: 'bg-blue-100 text-blue-700',
    low: 'bg-gray-100 text-gray-600',
};

const documentTypeClasses: Record<string, string> = {
    google_drive: 'bg-blue-100 text-blue-700',
    google_docs: 'bg-indigo-100 text-indigo-700',
    google_sheets: 'bg-emerald-100 text-emerald-700',
    pdf: 'bg-red-100 text-red-700',
    website: 'bg-sky-100 text-sky-700',
    github: 'bg-gray-100 text-gray-700',
    hosting: 'bg-amber-100 text-amber-700',
    other: 'bg-gray-100 text-gray-600',
};

const activeBoard = computed(() =>
    props.project.boards?.find((board: any) => board.id === selectedBoardId.value) ?? props.project.boards?.[0] ?? null
);

function cloneColumns(columns: any[] = []) {
    return JSON.parse(JSON.stringify(columns));
}

const localColumns = ref<any[]>(cloneColumns(props.project.boards?.[0]?.columns ?? []));

const allTasks = computed(() =>
    localColumns.value.flatMap((column: any) =>
        (column.tasks ?? []).map((task: any) => ({ ...task, column_name: column.name }))
    )
);

const completedTasks = computed(() => allTasks.value.filter((task: any) => task.status === 'done').length);
const overdueTasks = computed(() => allTasks.value.filter((task: any) => isTaskOverdue(task)).length);

watch(selectedBoardId, () => {
    localColumns.value = cloneColumns(activeBoard.value?.columns ?? []);
});

watch(() => props.project.boards, () => {
    localColumns.value = cloneColumns(activeBoard.value?.columns ?? []);
}, { deep: true });

function formatDate(value?: string | null) {
    if (!value) return '-';
    return format(parseISO(value), 'dd MMM yyyy');
}

function typeLabel(type: string) {
    return type.replace('google_', 'Google ').replace(/_/g, ' ');
}

function dueBadge(task: any) {
    if (!task.due_date || task.status === 'done') return null;
    const dueDate = parseISO(task.due_date);

    if (isToday(dueDate)) {
        return { label: 'Hari ini', class: 'bg-amber-100 text-amber-700' };
    }

    if (isPast(dueDate)) {
        return { label: 'Terlambat', class: 'bg-red-100 text-red-700' };
    }

    return { label: format(dueDate, 'dd MMM'), class: 'bg-gray-100 text-gray-600' };
}

function isTaskOverdue(task: any) {
    return task.due_date && task.status !== 'done' && isPast(parseISO(task.due_date));
}

function hasLongDescription(task: any) {
    return (task.description?.trim()?.length ?? 0) > 140;
}

function previewDescription(task: any) {
    const description = task.description?.trim() ?? '';

    if (!hasLongDescription(task) || isDescriptionExpanded(task.id)) {
        return description;
    }

    return `${description.slice(0, 140).trimEnd()}...`;
}

function isDescriptionExpanded(taskId: number) {
    return Boolean(expandedDescriptions.value[taskId]);
}

function toggleDescription(taskId: number) {
    expandedDescriptions.value[taskId] = !expandedDescriptions.value[taskId];
}

function resetTaskForm() {
    taskForm.value = {
        title: '',
        priority: 'medium',
        assigned_to: null,
        due_date: '',
    };
    creatingColumnId.value = null;
}

function submitTask(columnId: number) {
    router.post(route('tasks.store'), {
        project_id: props.project.id,
        board_column_id: columnId,
        title: taskForm.value.title,
        priority: taskForm.value.priority,
        assigned_to: taskForm.value.assigned_to,
        due_date: taskForm.value.due_date || null,
    }, {
        preserveScroll: true,
        onSuccess: resetTaskForm,
    });
}

async function onTaskChange(event: any, column: any) {
    const change = event.added ?? event.moved;
    if (!change?.element) return;

    try {
        await window.axios.post(route('tasks.move', change.element.id), {
            board_column_id: column.id,
            order: change.newIndex,
        });
    } catch {
        router.reload();
    }
}

function archiveProject() {
    if (!window.confirm('Arsipkan project ini?')) return;

    router.post(route('projects.archive', props.project.id), {}, {
        preserveScroll: true,
    });
}

function deleteProject() {
    deletingProject.value = true;

    router.delete(route('projects.destroy', props.project.id), {
        onFinish: () => {
            deletingProject.value = false;
            confirmingDeleteProject.value = false;
        },
    });
}
</script>

<template>
    <Head :title="project.name" />
    <AppLayout>
        <div class="mb-6">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                <div class="flex items-center gap-4">
                    <div
                        class="w-10 h-10 rounded-xl flex-shrink-0"
                        :style="{ backgroundColor: project.cover_color || '#6366f1' }"
                    />
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ project.name }}</h1>
                            <span :class="['text-xs px-2 py-0.5 rounded-full font-medium capitalize', statusColors[project.status] ?? 'bg-gray-100 text-gray-600']">
                                {{ project.status?.replace('_', ' ') }}
                            </span>
                        </div>
                        <p v-if="project.client_name" class="text-sm text-gray-500 mt-0.5">{{ project.client_name }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="text-right">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ project.progress }}%</p>
                        <p class="text-xs text-gray-400">Progress</p>
                    </div>
                    <div class="w-24 h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div class="h-full bg-indigo-500 rounded-full" :style="{ width: `${project.progress}%` }" />
                    </div>
                </div>
            </div>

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

        <div v-if="activeTab === 'overview'" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h3 class="font-semibold mb-4 text-gray-900 dark:text-white">Informasi Project</h3>
                <dl class="space-y-4">
                    <div v-if="project.description">
                        <dt class="text-xs text-gray-500 uppercase tracking-wide">Deskripsi</dt>
                        <dd class="text-sm text-gray-700 dark:text-gray-300 mt-1">{{ project.description }}</dd>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <dt class="text-xs text-gray-500">Tanggal Mulai</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(project.start_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Target Selesai</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ formatDate(project.end_date) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Prioritas</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white capitalize">{{ project.priority }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Manager</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-white">{{ project.manager?.name ?? '-' }}</dd>
                        </div>
                    </div>
                </dl>
            </div>

            <div class="space-y-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                    <h3 class="font-semibold mb-3 text-gray-900 dark:text-white">Ringkasan Task</h3>
                    <div class="grid grid-cols-3 gap-2 text-center">
                        <div>
                            <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ allTasks.length }}</p>
                            <p class="text-xs text-gray-400">Total</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-emerald-600">{{ completedTasks }}</p>
                            <p class="text-xs text-gray-400">Selesai</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold text-red-600">{{ overdueTasks }}</p>
                            <p class="text-xs text-gray-400">Terlambat</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                    <h3 class="font-semibold mb-3 text-gray-900 dark:text-white">Members</h3>
                    <div class="space-y-2">
                        <div v-for="member in project.members?.slice(0, 8)" :key="member.id" class="flex items-center gap-2">
                            <img :src="member.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(member.name)}&background=6366f1&color=fff`" :alt="member.name" class="w-7 h-7 rounded-full" />
                            <span class="text-sm text-gray-700 dark:text-gray-300">{{ member.name }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="activeTab === 'board'" class="space-y-4">
            <div v-if="project.boards?.length > 1" class="flex gap-2 overflow-x-auto">
                <button
                    v-for="board in project.boards"
                    :key="board.id"
                    @click="selectedBoardId = board.id"
                    :class="[
                        'px-3 py-1.5 text-sm rounded-lg border whitespace-nowrap',
                        selectedBoardId === board.id ? 'bg-indigo-600 text-white border-indigo-600' : 'border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300'
                    ]"
                >
                    {{ board.name }}
                </button>
            </div>

            <div v-if="activeBoard" class="flex justify-end">
                <Link :href="route('boards.show', [project.id, activeBoard.id])" class="text-sm text-indigo-600 hover:text-indigo-700">
                    Kelola board
                </Link>
            </div>

            <div v-if="!activeBoard" class="py-20 text-center text-gray-400">
                <Squares2X2Icon class="w-12 h-12 mx-auto mb-3" />
                <p>Belum ada board.</p>
            </div>

            <div v-else class="flex gap-4 overflow-x-auto pb-3">
                <section
                    v-for="column in localColumns"
                    :key="column.id"
                    class="w-[300px] flex-shrink-0 bg-gray-100 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800"
                >
                    <div class="flex items-center justify-between px-3 py-3 border-b border-gray-200 dark:border-gray-800">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ backgroundColor: column.color || '#94a3b8' }" />
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ column.name }}</h3>
                            <span class="text-xs text-gray-400">{{ column.tasks?.length ?? 0 }}</span>
                        </div>
                        <span v-if="column.wip_limit" class="text-[11px] px-1.5 py-0.5 rounded bg-white dark:bg-gray-800 text-gray-500">WIP {{ column.wip_limit }}</span>
                    </div>

                    <draggable
                        v-model="column.tasks"
                        item-key="id"
                        group="project-tasks"
                        class="min-h-[140px] p-3 space-y-2"
                        ghost-class="opacity-50"
                        @change="onTaskChange($event, column)"
                    >
                        <template #item="{ element: task }">
                            <article
                                :class="[
                                    'rounded-xl border bg-white p-3 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md dark:bg-gray-800',
                                    isTaskOverdue(task) ? 'border-red-200 dark:border-red-900' : 'border-gray-200 dark:border-gray-700'
                                ]"
                            >
                                <Link :href="route('tasks.show', task.id)" class="block">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-900 dark:text-white leading-snug">{{ task.title }}</p>
                                        <ExclamationTriangleIcon v-if="isTaskOverdue(task)" class="w-4 h-4 text-red-500 flex-shrink-0" />
                                    </div>
                                </Link>

                                <div v-if="task.description" class="mt-2">
                                    <p class="text-xs leading-5 text-gray-500 dark:text-gray-300 whitespace-pre-line">
                                        {{ previewDescription(task) }}
                                        <button
                                            v-if="hasLongDescription(task)"
                                            type="button"
                                            class="ml-1 inline font-medium text-indigo-600 hover:text-indigo-700"
                                            @click="toggleDescription(task.id)"
                                        >
                                            {{ isDescriptionExpanded(task.id) ? 'Show less' : 'Read more' }}
                                        </button>
                                    </p>
                                </div>

                                <div class="flex items-center gap-1.5 mt-3 flex-wrap">
                                    <span :class="['text-[11px] px-1.5 py-0.5 rounded capitalize', priorityClasses[task.priority] ?? 'bg-gray-100 text-gray-600']">{{ task.priority }}</span>
                                    <span v-if="dueBadge(task)" :class="['text-[11px] px-1.5 py-0.5 rounded', dueBadge(task)!.class]">{{ dueBadge(task)!.label }}</span>
                                </div>

                                <div class="flex items-center justify-between mt-3">
                                    <Link :href="route('tasks.show', task.id)" class="text-xs text-gray-400 hover:text-indigo-600">
                                        {{ task.code ?? `#${task.id}` }}
                                    </Link>
                                    <img
                                        v-if="task.assignee"
                                        :src="task.assignee.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(task.assignee.name)}&background=6366f1&color=fff`"
                                        :alt="task.assignee.name"
                                        class="w-6 h-6 rounded-full"
                                    />
                                </div>
                            </article>
                        </template>
                    </draggable>

                    <div class="px-3 pb-3">
                        <form v-if="creatingColumnId === column.id" @submit.prevent="submitTask(column.id)" class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-3 space-y-2">
                            <input v-model="taskForm.title" required type="text" class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" placeholder="Judul task..." />
                            <div class="grid grid-cols-2 gap-2">
                                <select v-model="taskForm.priority" class="text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                                <input v-model="taskForm.due_date" type="date" class="text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            </div>
                            <select v-model="taskForm.assigned_to" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option :value="null">Tanpa PIC</option>
                                <option v-for="member in project.members" :key="member.id" :value="member.id">{{ member.name }}</option>
                            </select>
                            <div class="flex items-center justify-end gap-2">
                                <button type="button" @click="resetTaskForm" class="text-xs text-gray-500">Batal</button>
                                <button type="submit" class="px-2.5 py-1.5 text-xs font-medium bg-indigo-600 text-white rounded-lg">Tambah</button>
                            </div>
                        </form>
                        <button
                            v-else
                            @click="creatingColumnId = column.id"
                            class="w-full flex items-center justify-center gap-1.5 px-3 py-2 text-sm text-gray-500 hover:text-indigo-600 hover:bg-white dark:hover:bg-gray-800 rounded-lg transition-colors"
                        >
                            <PlusIcon class="w-4 h-4" />
                            Tambah task
                        </button>
                    </div>
                </section>
            </div>
        </div>

        <div v-if="activeTab === 'list'" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div v-if="allTasks.length === 0" class="p-10 text-center text-gray-400">Belum ada task.</div>
            <Link
                v-for="task in allTasks"
                :key="task.id"
                :href="route('tasks.show', task.id)"
                class="flex items-center gap-3 px-4 py-3 hover:bg-gray-50 dark:hover:bg-gray-800"
            >
                <span :class="['w-2 h-2 rounded-full flex-shrink-0', {
                    'bg-red-500': task.priority === 'urgent',
                    'bg-orange-400': task.priority === 'high',
                    'bg-blue-400': task.priority === 'medium',
                    'bg-gray-300': task.priority === 'low',
                }]" />
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white truncate">{{ task.title }}</p>
                    <p class="text-xs text-gray-400">{{ task.column_name }} - {{ task.assignee?.name ?? 'Tanpa PIC' }}</p>
                </div>
                <span :class="['text-xs px-2 py-0.5 rounded capitalize', priorityClasses[task.priority] ?? 'bg-gray-100 text-gray-600']">{{ task.priority }}</span>
                <span v-if="task.due_date" class="text-xs text-gray-400 flex items-center gap-1">
                    <CalendarDaysIcon class="w-3.5 h-3.5" />
                    {{ formatDate(task.due_date) }}
                </span>
            </Link>
        </div>

        <div v-if="activeTab === 'documents'" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div class="flex items-center justify-between px-5 py-4">
                <h3 class="font-semibold text-gray-900 dark:text-white">Dokumen Project</h3>
                <Link :href="route('documents.create')" class="text-sm text-indigo-600 hover:text-indigo-700">Tambah dokumen</Link>
            </div>
            <div v-if="project.documents?.length === 0" class="p-10 text-center text-gray-400">Belum ada dokumen project.</div>
            <a
                v-for="document in project.documents"
                :key="document.id"
                :href="document.url"
                target="_blank"
                rel="noopener noreferrer"
                class="flex items-start gap-3 px-5 py-3 hover:bg-gray-50 dark:hover:bg-gray-800"
            >
                <DocumentTextIcon class="w-5 h-5 text-indigo-500 flex-shrink-0 mt-0.5" />
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ document.name }}</p>
                    <p v-if="document.description" class="text-xs text-gray-500 line-clamp-1">{{ document.description }}</p>
                </div>
                <span :class="['text-xs px-2 py-0.5 rounded-full capitalize', documentTypeClasses[document.type] ?? 'bg-gray-100 text-gray-600']">{{ typeLabel(document.type) }}</span>
            </a>
        </div>

        <div v-if="activeTab === 'shortcuts'" class="space-y-4">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white">Shortcut Project</h3>
                <Link
                    :href="route('shortcuts.create', { scope: 'project', project_id: project.id })"
                    class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg"
                >
                    <PlusIcon class="w-4 h-4" />
                    Tambah shortcut
                </Link>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3">
                <div v-if="project.shortcuts?.length === 0" class="col-span-full p-10 text-center text-gray-400 bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700">
                    Belum ada shortcut project.
                </div>
                <a
                    v-for="shortcut in project.shortcuts"
                    :key="shortcut.id"
                    :href="shortcut.url"
                    :target="shortcut.target ?? '_blank'"
                    rel="noopener noreferrer"
                    class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow"
                >
                    <div class="flex items-center gap-2 mb-2">
                        <span v-if="shortcut.icon" class="text-xl" :style="{ color: shortcut.color }">{{ shortcut.icon }}</span>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ shortcut.name }}</p>
                    </div>
                    <p v-if="shortcut.description" class="text-xs text-gray-500 line-clamp-2">{{ shortcut.description }}</p>
                    <p class="text-xs text-indigo-500 mt-2 truncate">{{ shortcut.url }}</p>
                </a>
            </div>
        </div>

        <div v-if="activeTab === 'members'" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div class="px-5 py-4">
                <h3 class="font-semibold text-gray-900 dark:text-white">Anggota Project</h3>
            </div>
            <div v-for="member in project.members" :key="member.id" class="flex items-center gap-3 px-5 py-3">
                <img :src="member.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(member.name)}&background=6366f1&color=fff`" :alt="member.name" class="w-9 h-9 rounded-full" />
                <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900 dark:text-white">{{ member.name }}</p>
                    <p class="text-xs text-gray-400">{{ member.email }}</p>
                </div>
                <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-300 capitalize">{{ member.pivot?.role ?? 'member' }}</span>
            </div>
        </div>

        <div v-if="activeTab === 'activity'" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div v-if="activities.length === 0" class="p-10 text-center text-gray-400">Belum ada aktivitas tercatat.</div>
            <div v-for="activity in activities" :key="activity.id" class="flex gap-3 px-5 py-3">
                <div class="w-2 h-2 mt-2 rounded-full bg-indigo-500 flex-shrink-0" />
                <div class="flex-1 min-w-0">
                    <p class="text-sm text-gray-900 dark:text-white">{{ activity.description }}</p>
                    <p class="text-xs text-gray-400 mt-0.5">
                        {{ activity.causer?.name ?? 'System' }} - {{ format(parseISO(activity.created_at), 'dd MMM yyyy HH:mm') }}
                    </p>
                </div>
            </div>
        </div>

        <div v-if="activeTab === 'settings'" class="max-w-2xl bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-4">
                <h3 class="font-semibold text-gray-900 dark:text-white">Settings Project</h3>
                <div class="flex flex-wrap gap-2">
                    <Link :href="route('projects.edit', project.id)" class="px-3 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg">
                        Edit
                    </Link>
                    <button @click="archiveProject" class="px-3 py-2 text-sm font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 rounded-lg">
                        Archive
                    </button>
                    <button @click="confirmingDeleteProject = true" class="px-3 py-2 text-sm font-medium text-red-600 bg-red-50 hover:bg-red-100 rounded-lg">
                        Delete
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <p class="text-xs text-gray-500">Kode Project</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ project.code ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Budget</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ project.budget ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Workspace Members</p>
                    <p class="font-medium text-gray-900 dark:text-white">{{ workspaceMembers.length }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">Warna Cover</p>
                    <div class="flex items-center gap-2">
                        <span class="w-4 h-4 rounded-full" :style="{ backgroundColor: project.cover_color || '#6366f1' }" />
                        <span class="font-medium text-gray-900 dark:text-white">{{ project.cover_color }}</span>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="confirmingDeleteProject" max-width="lg" @close="!deletingProject && (confirmingDeleteProject = false)">
            <div class="p-6">
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 items-center justify-center rounded-full bg-red-100 text-red-600">
                        <ExclamationTriangleIcon class="h-6 w-6" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Hapus project?</h3>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                            Project <span class="font-semibold">{{ project.name }}</span> akan dipindahkan ke status terhapus.
                            Task, board, dokumen, dan shortcut terkait tidak akan tampil pada daftar aktif.
                        </p>
                        <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                            Sistem menyediakan undo sementara setelah hapus. Gunakan hanya jika Anda yakin.
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button
                        type="button"
                        class="rounded-lg border border-gray-200 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="deletingProject"
                        @click="confirmingDeleteProject = false"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="deletingProject"
                        @click="deleteProject"
                    >
                        {{ deletingProject ? 'Menghapus...' : 'Ya, hapus project' }}
                    </button>
                </div>
            </div>
        </Modal>
    </AppLayout>
</template>
