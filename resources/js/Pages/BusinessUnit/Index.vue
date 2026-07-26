<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, CheckIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    units: any[];
}>();

const page = usePage();
const errors = computed(() => page.props.errors as Record<string, string | undefined>);

const form = ref({
    name: '',
    code: '',
    description: '',
    color: '#14b8a6',
    is_active: true,
});
const editingId = ref<number | null>(null);
const saving = ref(false);

function resetForm() {
    form.value = {
        name: '',
        code: '',
        description: '',
        color: '#14b8a6',
        is_active: true,
    };
}

watch(() => editingId.value, (id) => {
    if (!id) {
        resetForm();
        return;
    }

    const unit = props.units.find((item) => item.id === id);
    if (unit) {
        form.value = {
            name: unit.name ?? '',
            code: unit.code ?? '',
            description: unit.description ?? '',
            color: unit.color ?? '#14b8a6',
            is_active: unit.is_active ?? true,
        };
    }
});

const isEditing = computed(() => editingId.value !== null);

function submit() {
    saving.value = true;

    const payload = { ...form.value };
    const options = {
        preserveScroll: true,
        onFinish: () => {
            saving.value = false;
        },
        onSuccess: () => {
            editingId.value = null;
            resetForm();
        },
    };

    if (editingId.value) {
        router.put(route('business-units.update', editingId.value), payload, options);
        return;
    }

    router.post(route('business-units.store'), payload, options);
}

function edit(unit: any) {
    editingId.value = unit.id;
}

function createNew() {
    editingId.value = null;
    resetForm();
}

function destroy(unit: any) {
    if (!window.confirm(`Hapus business unit "${unit.name}"?`)) return;
    router.delete(route('business-units.destroy', unit.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="Business Units" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">Master Data</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Business Units</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Gunung Media dan GMComp dikelola sebagai unit bisnis terpisah dalam satu aplikasi.
                    </p>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700"
                    @click="createNew"
                >
                    <PlusIcon class="h-4 w-4" />
                    New Unit
                </button>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 lg:col-span-1">
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ isEditing ? 'Edit Business Unit' : 'Create Business Unit' }}</h2>
                    <form class="mt-4 space-y-3" @submit.prevent="submit">
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Name</label>
                            <input v-model="form.name" type="text" required
                                :class="['w-full rounded-lg text-sm dark:bg-gray-700 dark:text-white', errors.name ? 'border-red-300 focus:border-red-500 focus:ring-red-500 dark:border-red-500' : 'border-gray-300 dark:border-gray-600']" />
                            <p v-if="errors.name" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ errors.name }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Code</label>
                            <input v-model="form.code" type="text"
                                :class="['w-full rounded-lg text-sm dark:bg-gray-700 dark:text-white', errors.code ? 'border-red-300 focus:border-red-500 focus:ring-red-500 dark:border-red-500' : 'border-gray-300 dark:border-gray-600']" />
                            <p v-if="errors.code" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ errors.code }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Color</label>
                            <input v-model="form.color" type="color"
                                :class="['h-10 w-full rounded-lg border p-1', errors.color ? 'border-red-300 dark:border-red-500' : 'border-gray-300 dark:border-gray-600']" />
                            <p v-if="errors.color" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ errors.color }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs text-gray-500">Description</label>
                            <textarea v-model="form.description" rows="4"
                                :class="['w-full rounded-lg text-sm dark:bg-gray-700 dark:text-white', errors.description ? 'border-red-300 focus:border-red-500 focus:ring-red-500 dark:border-red-500' : 'border-gray-300 dark:border-gray-600']" />
                            <p v-if="errors.description" class="mt-1 text-xs text-red-600 dark:text-red-400">{{ errors.description }}</p>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-teal-600" />
                            Active
                        </label>
                        <div class="flex items-center justify-end gap-2">
                            <button
                                v-if="isEditing"
                                type="button"
                                class="rounded-lg px-3 py-2 text-sm text-gray-500 hover:text-gray-700 dark:text-gray-300"
                                @click="editingId = null"
                            >
                                <XMarkIcon class="inline h-4 w-4" />
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60"
                                :disabled="saving"
                            >
                                <CheckIcon class="h-4 w-4" />
                                {{ saving ? 'Saving...' : (isEditing ? 'Update' : 'Create') }}
                            </button>
                        </div>
                    </form>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 lg:col-span-2">
                    <div class="mb-4 flex items-center justify-between">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Registered Units</h2>
                        <span class="text-xs text-gray-400">{{ units.length }} items</span>
                    </div>

                    <div v-if="units.length === 0" class="rounded-xl border border-dashed border-gray-200 p-6 text-sm text-gray-400 dark:border-gray-700">
                        Belum ada business unit.
                    </div>

                    <div v-else class="space-y-3">
                        <div v-for="unit in units" :key="unit.id" class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                            <div class="flex items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2">
                                        <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: unit.color || '#14b8a6' }" />
                                        <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ unit.name }}</p>
                                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] text-gray-500 dark:bg-gray-700 dark:text-gray-300">{{ unit.code || 'No code' }}</span>
                                        <span :class="['rounded-full px-2 py-0.5 text-[11px]', unit.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700']">
                                            {{ unit.is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                    <p v-if="unit.description" class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ unit.description }}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button type="button" class="rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-600 hover:border-teal-300 hover:text-teal-600 dark:border-gray-700 dark:text-gray-300" @click="edit(unit)">
                                        <PencilIcon class="inline h-4 w-4" />
                                        Edit
                                    </button>
                                    <button type="button" class="rounded-lg border border-red-200 px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:border-red-900/40 dark:hover:bg-red-950/30" @click="destroy(unit)">
                                        <TrashIcon class="inline h-4 w-4" />
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
