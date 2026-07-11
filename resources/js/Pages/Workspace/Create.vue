<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    name: '',
    description: '',
    visibility: 'private' as 'private' | 'public',
});

const submit = () => {
    form.post(route('workspaces.store'));
};
</script>

<template>
    <Head title="Buat Workspace" />
    <AppLayout>
        <div class="max-w-lg mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('workspaces.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Buat Workspace Baru</h1>
            </div>

            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama Workspace *</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                        placeholder="Nama workspace Anda..."
                    />
                    <p v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white resize-none"
                        placeholder="Deskripsi workspace..."
                    />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Visibilitas</label>
                    <div class="flex gap-3">
                        <label
                            v-for="opt in [{ value: 'private', label: 'Private', desc: 'Hanya anggota yang dapat melihat' }, { value: 'public', label: 'Public', desc: 'Semua orang dapat bergabung' }]"
                            :key="opt.value"
                            :class="[
                                'flex-1 p-3 rounded-lg border-2 cursor-pointer transition-colors',
                                form.visibility === opt.value
                                    ? 'border-indigo-500 bg-indigo-50 dark:bg-indigo-900/20'
                                    : 'border-gray-200 dark:border-gray-600 hover:border-gray-300'
                            ]"
                        >
                            <input type="radio" v-model="form.visibility" :value="opt.value" class="sr-only" />
                            <p class="text-sm font-medium text-gray-900 dark:text-white">{{ opt.label }}</p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ opt.desc }}</p>
                        </label>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="$inertia.visit(route('workspaces.index'))" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50 transition-colors"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Buat Workspace' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
