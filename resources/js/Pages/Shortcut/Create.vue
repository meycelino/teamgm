<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    editShortcut?: any;
    projects?: any[];
    categories?: string[];
    defaults?: {
        scope?: 'personal' | 'workspace' | 'project';
        project_id?: number | null;
        category?: string;
        show_on_dashboard?: boolean;
    };
}>();

const form = useForm({
    name: props.editShortcut?.name ?? '',
    url: props.editShortcut?.url ?? '',
    description: props.editShortcut?.description ?? '',
    icon: props.editShortcut?.icon ?? '',
    color: props.editShortcut?.color ?? '#6366f1',
    category: props.editShortcut?.category ?? props.defaults?.category ?? 'Other',
    type: props.editShortcut?.type ?? 'card',
    target: props.editShortcut?.target ?? '_blank',
    scope: (props.editShortcut?.scope ?? props.defaults?.scope ?? 'personal') as 'personal' | 'workspace' | 'project',
    project_id: props.editShortcut?.project_id ?? props.defaults?.project_id ?? null as number | null,
    is_active: props.editShortcut?.is_active ?? true,
    show_on_dashboard: props.editShortcut?.show_on_dashboard ?? props.defaults?.show_on_dashboard ?? true,
    is_favorite: props.editShortcut?.is_favorite ?? false,
});

const submit = () => {
    if (props.editShortcut) {
        form.patch(route('shortcuts.update', props.editShortcut.id));
    } else {
        form.post(route('shortcuts.store'));
    }
};
</script>

<template>
    <Head :title="editShortcut ? 'Edit Shortcut' : 'Add Shortcut'" />
    <AppLayout>
        <div class="max-w-lg mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('shortcuts.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ editShortcut ? 'Edit Shortcut' : 'Add Shortcut' }}</h1>
            </div>

            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama *</label>
                    <input v-model="form.name" type="text" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Nama shortcut..." />
                    <p v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">URL *</label>
                    <input v-model="form.url" type="url" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="https://..." />
                    <p v-if="form.errors.url" class="text-xs text-red-500 mt-1">{{ form.errors.url }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                    <input v-model="form.description" type="text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Keterangan singkat..." />
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Icon</label>
                        <input v-model="form.icon" type="text" maxlength="50" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white text-center text-xl" placeholder="🔗" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Warna</label>
                        <div class="flex items-center gap-2">
                            <input v-model="form.color" type="color" class="w-10 h-10 rounded cursor-pointer border-0 p-0" />
                            <span class="text-sm text-gray-500">{{ form.color }}</span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Kategori</label>
                        <select v-model="form.category" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option v-for="category in (categories ?? ['Other'])" :key="category" :value="category">{{ category }}</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Target</label>
                        <select v-model="form.target" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option value="_blank">Tab baru</option>
                            <option value="_self">Tab saat ini</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Tampilan</label>
                    <div class="flex gap-2">
                        <label v-for="opt in ['card', 'button']" :key="opt"
                            :class="['flex-1 py-2 text-center text-sm rounded-lg border-2 cursor-pointer capitalize', form.type === opt ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-200 dark:border-gray-600 text-gray-500']"
                        >
                            <input type="radio" v-model="form.type" :value="opt" class="sr-only" />
                            {{ opt }}
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Scope</label>
                    <div class="flex gap-2">
                        <label v-for="opt in ['personal', 'workspace', 'project']" :key="opt"
                            :class="['flex-1 py-2 text-center text-sm rounded-lg border-2 cursor-pointer capitalize', form.scope === opt ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20 text-indigo-700' : 'border-gray-200 dark:border-gray-600 text-gray-500']"
                        >
                            <input type="radio" v-model="form.scope" :value="opt" class="sr-only" />
                            {{ opt }}
                        </label>
                    </div>
                </div>

                <div v-if="form.scope === 'project'">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Project *</label>
                    <select v-model="form.project_id" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                        <option :value="null">Pilih project...</option>
                        <option v-for="project in (projects ?? [])" :key="project.id" :value="project.id">{{ project.name }}</option>
                    </select>
                    <p v-if="form.errors.project_id" class="text-xs text-red-500 mt-1">{{ form.errors.project_id }}</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_favorite" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Tandai sebagai favorit</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="form.is_active" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Aktif</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer sm:col-span-2">
                        <input v-model="form.show_on_dashboard" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Tampilkan di dashboard</span>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="$inertia.visit(route('shortcuts.index'))" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</button>
                    <button type="submit" :disabled="form.processing" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                        {{ form.processing ? 'Menyimpan...' : (editShortcut ? 'Simpan' : 'Tambah Shortcut') }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
