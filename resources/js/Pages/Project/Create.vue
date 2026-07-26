<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps<{
    workspaceId: number | null;
    members: any[];
    businessUnits?: any[];
}>();

const form = useForm({
    business_unit_id: null as number | null,
    name: '',
    code: '',
    description: '',
    client_name: '',
    manager_id: null as number | null,
    start_date: '',
    end_date: '',
    priority: 'medium',
    budget: '',
    cover_color: '#6366f1',
});

const submit = () => {
    form.post(route('projects.store'));
};

const colorOptions = ['#6366f1','#8b5cf6','#ec4899','#ef4444','#f59e0b','#10b981','#06b6d4','#3b82f6','#84cc16','#f97316'];
</script>

<template>
    <Head title="Buat Project" />
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('projects.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Buat Project Baru</h1>
            </div>

            <form @submit.prevent="submit" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <!-- Cover Color -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">Warna Project</label>
                    <div class="flex gap-2 flex-wrap">
                        <button
                            v-for="color in colorOptions"
                            :key="color"
                            type="button"
                            @click="form.cover_color = color"
                            :class="['w-8 h-8 rounded-full transition-transform', form.cover_color === color ? 'ring-2 ring-offset-2 ring-gray-400 scale-110' : 'hover:scale-105']"
                            :style="{ backgroundColor: color }"
                        />
                    </div>
                </div>

                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Business Unit</label>
                    <select
                        v-model="form.business_unit_id"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                    >
                        <option :value="null">Pilih unit bisnis...</option>
                        <option v-for="unit in (businessUnits ?? [])" :key="unit.id" :value="unit.id">{{ unit.name }}</option>
                    </select>
                </div>

                <!-- Name -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama Project *</label>
                    <input
                        v-model="form.name"
                        type="text"
                        required
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                        placeholder="Nama project..."
                    />
                    <p v-if="form.errors.name" class="text-xs text-red-500 mt-1">{{ form.errors.name }}</p>
                </div>

                <!-- Code -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Kode Project</label>
                    <input
                        v-model="form.code"
                        type="text"
                        maxlength="10"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white uppercase"
                        placeholder="PROJ (opsional)"
                    />
                </div>

                <!-- Description -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                    <textarea
                        v-model="form.description"
                        rows="3"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white resize-none"
                        placeholder="Deskripsi project..."
                    />
                </div>

                <!-- Client & Manager -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Client</label>
                        <input
                            v-model="form.client_name"
                            type="text"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                            placeholder="Nama client..."
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Project Manager</label>
                        <select
                            v-model="form.manager_id"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                        >
                            <option :value="null">Pilih manager...</option>
                            <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                        </select>
                    </div>
                </div>

                <!-- Dates -->
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Tanggal Mulai</label>
                        <input
                            v-model="form.start_date"
                            type="date"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                        />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Target Selesai</label>
                        <input
                            v-model="form.end_date"
                            type="date"
                            class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                        />
                    </div>
                </div>

                <!-- Priority -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Prioritas</label>
                    <select
                        v-model="form.priority"
                        class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                    >
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </div>

                <!-- Submit -->
                <div class="flex items-center justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <button type="button" @click="$inertia.visit(route('projects.index'))" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50 transition-colors"
                    >
                        {{ form.processing ? 'Menyimpan...' : 'Buat Project' }}
                    </button>
                </div>
            </form>
        </div>
    </AppLayout>
</template>
