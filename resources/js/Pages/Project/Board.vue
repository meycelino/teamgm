<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import { PlusIcon } from '@heroicons/vue/24/outline';
import { format, isPast, isToday, parseISO } from 'date-fns';

const props = defineProps<{
    project: any;
    board: any;
    members: any[];
    activities?: any[];
}>();

const columns = ref<any[]>(JSON.parse(JSON.stringify(props.board.columns ?? [])));
const creatingColumnId = ref<number | null>(null);
const editingColumnId = ref<number | null>(null);
const boardName = ref(props.board.name ?? '');
const newColumn = ref({
    name: '',
    color: '#94a3b8',
});
const taskForm = ref({
    title: '',
    priority: 'medium',
    assigned_to: null as number | null,
    due_date: '',
});
const boardSaving = ref(false);
const columnSaving = ref(false);
const expandedDescriptions = ref<Record<number, boolean>>({});

const priorityClasses: Record<string, string> = {
    urgent: 'bg-red-100 text-red-700',
    high: 'bg-orange-100 text-orange-700',
    medium: 'bg-blue-100 text-blue-700',
    low: 'bg-gray-100 text-gray-600',
};

function dueBadge(task: any) {
    if (!task.due_date || task.status === 'done') return null;
    const dueDate = parseISO(task.due_date);

    if (isToday(dueDate)) return { label: 'Hari ini', class: 'bg-amber-100 text-amber-700' };
    if (isPast(dueDate)) return { label: 'Terlambat', class: 'bg-red-100 text-red-700' };
    return { label: format(dueDate, 'dd MMM'), class: 'bg-gray-100 text-gray-600' };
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

function resetColumnForm() {
    newColumn.value = {
        name: '',
        color: '#94a3b8',
    };
}

async function saveBoard() {
    boardSaving.value = true;

    try {
        await router.put(route('boards.update', [props.project.id, props.board.id]), {
            name: boardName.value,
        }, {
            preserveScroll: true,
        });
    } finally {
        boardSaving.value = false;
    }
}

async function addColumn() {
    columnSaving.value = true;

    try {
        await router.post(route('columns.store', [props.project.id, props.board.id]), {
            name: newColumn.value.name,
            color: newColumn.value.color,
        }, {
            preserveScroll: true,
        });
        resetColumnForm();
    } finally {
        columnSaving.value = false;
    }
}

async function saveColumn(column: any) {
    editingColumnId.value = null;
    await window.axios.put(route('columns.update', [props.project.id, props.board.id, column.id]), {
        name: column.name,
        color: column.color,
        is_active: column.is_active ?? true,
        is_completed: column.is_completed ?? false,
        auto_complete: column.auto_complete ?? false,
    });
}

async function removeColumn(column: any) {
    const targetColumns = columns.value.filter((item) => item.id !== column.id);
    let moveToColumnId: number | null = null;

    if ((column.tasks?.length ?? 0) > 0) {
        const choice = window.prompt(
            `Kolom ini masih memiliki task.\nMasukkan ID kolom tujuan untuk memindahkan task sebelum hapus, atau kosongkan untuk batal.\n${targetColumns.map((item) => `${item.id}: ${item.name}`).join('\n')}`
        );

        if (!choice) return;

        moveToColumnId = Number(choice);
        if (!targetColumns.some((item) => item.id === moveToColumnId)) return;
    }

    await router.delete(route('columns.destroy', [props.project.id, props.board.id, column.id]), {
        data: moveToColumnId ? { move_to_column_id: moveToColumnId } : {},
        preserveScroll: true,
    });
}

async function reorderColumns() {
    await window.axios.post(route('columns.reorder', [props.project.id, props.board.id]), {
        ids: columns.value.map((column) => column.id),
    });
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

watch(() => props.board.name, (value) => {
    boardName.value = value ?? '';
});

watch(() => props.board.columns, (value) => {
    columns.value = JSON.parse(JSON.stringify(value ?? []));
}, { deep: true });
</script>

<template>
    <Head :title="`${board.name} - ${project.name}`" />
    <AppLayout>
        <div class="mb-6 space-y-3">
            <Link :href="route('projects.show', project.id)" class="text-sm text-indigo-600 hover:text-indigo-700">{{ project.name }}</Link>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                <div class="max-w-xl flex-1">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Board name</label>
                    <div class="flex gap-2">
                        <input v-model="boardName" type="text" class="flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm" />
                        <button type="button" @click="saveBoard" :disabled="boardSaving" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg disabled:opacity-50">
                            {{ boardSaving ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </div>
                <div class="w-full lg:w-[320px]">
                    <label class="block text-xs font-medium text-gray-500 mb-1">Kolom baru</label>
                    <div class="grid grid-cols-[1fr_auto] gap-2">
                        <input v-model="newColumn.name" type="text" class="rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm" placeholder="Nama kolom" />
                        <button type="button" @click="addColumn" :disabled="columnSaving || !newColumn.name.trim()" class="px-4 py-2 text-sm font-medium text-white bg-gray-900 dark:bg-gray-700 rounded-lg disabled:opacity-50">
                            {{ columnSaving ? '...' : 'Tambah' }}
                        </button>
                    </div>
                    <div class="mt-2 flex items-center gap-2">
                        <input v-model="newColumn.color" type="color" class="w-10 h-10 rounded border-0 p-0" />
                        <button type="button" @click="resetColumnForm" class="text-xs text-gray-500">Reset</button>
                    </div>
                </div>
            </div>
        </div>

        <draggable
            v-model="columns"
            item-key="id"
            handle=".column-handle"
            class="flex gap-4 overflow-x-auto pb-3"
            @end="reorderColumns"
        >
            <template #item="{ element: column }">
                <section
                    :class="['w-[300px] flex-shrink-0 bg-gray-100 dark:bg-gray-900 rounded-xl border border-gray-200 dark:border-gray-800', column.is_active === false ? 'opacity-70' : '']"
                >
                <div class="flex items-center justify-between px-3 py-3 border-b border-gray-200 dark:border-gray-800">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <span class="w-2.5 h-2.5 rounded-full flex-shrink-0" :style="{ backgroundColor: column.color || '#94a3b8' }" />
                        <div class="min-w-0 flex-1">
                            <input
                                v-if="editingColumnId === column.id"
                                v-model="column.name"
                                type="text"
                                class="w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm"
                                @keyup.enter="saveColumn(column)"
                                @keyup.escape="editingColumnId = null"
                                @blur="saveColumn(column)"
                            />
                            <button
                                v-else
                                type="button"
                                class="column-handle w-full text-left text-sm font-semibold text-gray-900 dark:text-white truncate"
                                @click="editingColumnId = column.id"
                            >
                                {{ column.name }}
                            </button>
                        </div>
                        <span class="text-xs text-gray-400">{{ column.tasks?.length ?? 0 }}</span>
                    </div>
                    <div class="flex items-center gap-1 ml-2">
                        <input v-model="column.color" type="color" class="w-6 h-6 rounded border-0 p-0" title="Color" />
                        <button type="button" @click="saveColumn(column)" class="text-xs text-indigo-600">Simpan</button>
                        <button type="button" @click="removeColumn(column)" class="text-xs text-red-600">Hapus</button>
                    </div>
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
                        <article class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm transition-all hover:-translate-y-0.5 hover:border-gray-300 hover:shadow-md dark:border-gray-700 dark:bg-gray-800">
                            <Link :href="route('tasks.show', task.id)" class="block">
                                <p class="text-sm font-semibold leading-snug text-gray-900 dark:text-white">{{ task.title }}</p>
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

                            <div class="mt-3 flex items-center gap-1.5 flex-wrap">
                                <span :class="['rounded-md px-1.5 py-0.5 text-[11px] capitalize', priorityClasses[task.priority] ?? 'bg-gray-100 text-gray-600']">
                                    {{ task.priority }}
                                </span>
                                <span v-if="dueBadge(task)" :class="['rounded-md px-1.5 py-0.5 text-[11px]', dueBadge(task)!.class]">
                                    {{ dueBadge(task)!.label }}
                                </span>
                            </div>

                            <div class="mt-3 flex items-center justify-between gap-2">
                                <Link :href="route('tasks.show', task.id)" class="text-[11px] font-medium text-gray-400 hover:text-indigo-600">
                                    Open card
                                </Link>

                                <div v-if="task.assignee" class="flex items-center gap-2">
                                    <img
                                        :src="task.assignee.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(task.assignee.name)}&background=6366f1&color=fff`"
                                        :alt="task.assignee.name"
                                        :title="task.assignee.name"
                                        class="h-7 w-7 rounded-full border border-white object-cover shadow-sm"
                                    />
                                </div>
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
                            <option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option>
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
            </template>
        </draggable>
    </AppLayout>
</template>
