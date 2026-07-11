<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    projects: any[];
    editDocument?: any;
}>();

const documentTypes = [
    { value: 'google_drive', label: 'Drive' },
    { value: 'google_docs', label: 'Docs' },
    { value: 'google_sheets', label: 'Sheets' },
    { value: 'pdf', label: 'PDF' },
    { value: 'image', label: 'Image' },
    { value: 'website', label: 'Website' },
    { value: 'github', label: 'GitHub' },
    { value: 'hosting', label: 'Hosting' },
    { value: 'design', label: 'Design' },
    { value: 'contract', label: 'Contract' },
    { value: 'report', label: 'Report' },
    { value: 'other', label: 'Other' },
];

const form = useForm({
    title: props.editDocument?.title ?? '',
    url: props.editDocument?.url ?? '',
    description: props.editDocument?.description ?? '',
    type: props.editDocument?.type ?? 'website',
    project_id: props.editDocument?.project_id ?? null as number | null,
});

const submit = () => {
    if (props.editDocument) {
        form.patch(route('documents.update', props.editDocument.id));
    } else {
        form.post(route('documents.store'));
    }
};
</script>

<template>
    <Head :title="editDocument ? 'Edit Document' : 'Add Document'" />
    <AppLayout>
        <div class="max-w-lg mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('documents.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ editDocument ? 'Edit Document' : 'Add Document' }}</h1>
            </div>

            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Judul *</label>
                    <input v-model="form.title" type="text" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Judul dokumen..." />
                    <p v-if="form.errors.title" class="text-xs text-red-500 mt-1">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tipe</label>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                        <label v-for="opt in documentTypes" :key="opt.value"
                            :class="['py-2 text-center text-xs rounded-lg border-2 cursor-pointer', form.type === opt.value ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700 font-medium' : 'border-gray-200 dark:border-gray-600 text-gray-500']"
                        >
                            <input type="radio" v-model="form.type" :value="opt.value" class="sr-only" />
                            {{ opt.label }}
                        </label>
                    </div>
                    <p v-if="form.errors.type" class="text-xs text-red-500 mt-1">{{ form.errors.type }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">URL *</label>
                    <input v-model="form.url" type="url" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="https://..." />
                    <p v-if="form.errors.url" class="text-xs text-red-500 mt-1">{{ form.errors.url }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                    <textarea v-model="form.description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white resize-none" placeholder="Keterangan..." />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Project (opsional)</label>
                    <select v-model="form.project_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                        <option :value="null">Global (tidak terikat project)</option>
                        <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }}</option>
                    </select>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="$inertia.visit(route('documents.index'))" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</button>
                    <button type="submit" :disabled="form.processing" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                        {{ form.processing ? 'Menyimpan...' : (editDocument ? 'Simpan' : 'Tambah') }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
