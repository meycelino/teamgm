<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';

const props = defineProps<{
    projects: any[];
}>();

const firstProject = props.projects[0] ?? null;
const firstBoard = firstProject?.boards?.find((board: any) => board.is_default) ?? firstProject?.boards?.[0] ?? null;
const firstColumn = firstBoard?.columns?.[0] ?? null;

const form = useForm({
    project_id: firstProject?.id ?? null as number | null,
    board_column_id: firstColumn?.id ?? null as number | null,
    title: '',
    description: '',
    priority: 'medium',
    assigned_to: null as number | null,
    due_date: '',
    estimated_hours: '',
    redirect_to: 'show',
});

const selectedProject = computed(() => props.projects.find((project: any) => project.id === form.project_id) ?? null);
const selectedBoard = computed(() =>
    selectedProject.value?.boards?.find((board: any) => board.is_default) ?? selectedProject.value?.boards?.[0] ?? null
);
const columns = computed(() => selectedBoard.value?.columns ?? []);
const members = computed(() => selectedProject.value?.members ?? []);

watch(() => form.project_id, () => {
    form.board_column_id = columns.value[0]?.id ?? null;
    form.assigned_to = null;
});

const submit = () => {
    form.post(route('tasks.store'));
};
</script>

<template>
    <Head title="Buat Task" />
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('my-tasks'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Buat Task Baru</h1>
            </div>

            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Project *</label>
                        <select v-model="form.project_id" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option :value="null">Pilih project...</option>
                            <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.name }}</option>
                        </select>
                        <p v-if="form.errors.project_id" class="text-xs text-red-500 mt-1">{{ form.errors.project_id }}</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Kolom *</label>
                        <select v-model="form.board_column_id" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option :value="null">Pilih kolom...</option>
                            <option v-for="column in columns" :key="column.id" :value="column.id">{{ column.name }}</option>
                        </select>
                        <p v-if="form.errors.board_column_id" class="text-xs text-red-500 mt-1">{{ form.errors.board_column_id }}</p>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Judul *</label>
                    <input v-model="form.title" type="text" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Judul task..." />
                    <p v-if="form.errors.title" class="text-xs text-red-500 mt-1">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                    <textarea v-model="form.description" rows="4" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white resize-none" placeholder="Detail pekerjaan..." />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Prioritas</label>
                        <select v-model="form.priority" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option value="low">Low</option>
                            <option value="medium">Medium</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">PIC</label>
                        <select v-model="form.assigned_to" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option :value="null">Tanpa PIC</option>
                            <option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deadline</label>
                        <input v-model="form.due_date" type="date" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="$inertia.visit(route('my-tasks'))" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</button>
                    <button type="submit" :disabled="form.processing" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                        {{ form.processing ? 'Menyimpan...' : 'Buat Task' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
