<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, XMarkIcon, CheckIcon, ChevronDownIcon, ChevronRightIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    pipelines: any[];
    businessUnits: any[];
}>();

const expandedPipeline = ref<number | null>(null);
const showPipelineModal = ref(false);
const showStageModal = ref(false);
const editingPipelineId = ref<number | null>(null);
const editingStageId = ref<number | null>(null);
const editingForPipelineId = ref<number | null>(null);
const saving = ref(false);

const defaultPipelineForm = () => ({
    business_unit_id: null as number | null,
    name: '', description: '', is_default: false, is_active: true,
});

const defaultStageForm = () => ({
    name: '', color: '#60a5fa', probability: 0,
    is_won: false, is_lost: false, is_active: true,
});

const pipelineForm = ref(defaultPipelineForm());
const stageForm = ref(defaultStageForm());

function openCreatePipeline() {
    editingPipelineId.value = null;
    pipelineForm.value = defaultPipelineForm();
    showPipelineModal.value = true;
}

function openEditPipeline(p: any) {
    editingPipelineId.value = p.id;
    pipelineForm.value = {
        business_unit_id: p.business_unit_id,
        name: p.name ?? '',
        description: p.description ?? '',
        is_default: p.is_default ?? false,
        is_active: p.is_active ?? true,
    };
    showPipelineModal.value = true;
}

function openCreateStage(pipelineId: number) {
    editingStageId.value = null;
    editingForPipelineId.value = pipelineId;
    stageForm.value = defaultStageForm();
    showStageModal.value = true;
}

function openEditStage(pipelineId: number, stage: any) {
    editingStageId.value = stage.id;
    editingForPipelineId.value = pipelineId;
    stageForm.value = {
        name: stage.name ?? '',
        color: stage.color ?? '#60a5fa',
        probability: stage.probability ?? 0,
        is_won: stage.is_won ?? false,
        is_lost: stage.is_lost ?? false,
        is_active: stage.is_active ?? true,
    };
    showStageModal.value = true;
}

function submitPipeline() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showPipelineModal.value = false; } };
    editingPipelineId.value
        ? router.put(route('pipelines.update', editingPipelineId.value), pipelineForm.value, opts)
        : router.post(route('pipelines.store'), pipelineForm.value, opts);
}

function submitStage() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showStageModal.value = false; } };
    if (editingStageId.value) {
        router.put(route('pipelines.stages.update', { pipeline: editingForPipelineId.value, stage: editingStageId.value }), stageForm.value, opts);
    } else {
        router.post(route('pipelines.stages.store', { pipeline: editingForPipelineId.value }), stageForm.value, opts);
    }
}

function destroyPipeline(p: any) {
    if (!confirm(`Hapus pipeline "${p.name}"?`)) return;
    router.delete(route('pipelines.destroy', p.id), { preserveScroll: true });
}

function destroyStage(pipelineId: number, stage: any) {
    if (!confirm(`Hapus stage "${stage.name}"?`)) return;
    router.delete(route('pipelines.stages.destroy', { pipeline: pipelineId, stage: stage.id }), { preserveScroll: true });
}
</script>

<template>
    <Head title="Pipeline Manager – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Pipeline Manager</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Kelola pipeline penjualan dan tahapan deal untuk setiap Business Unit.</p>
                </div>
                <button @click="openCreatePipeline" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                    <PlusIcon class="h-4 w-4" /> Tambah Pipeline
                </button>
            </div>

            <div v-if="pipelines.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-8 text-center text-sm text-gray-400 dark:border-gray-700">
                Belum ada pipeline. <button @click="openCreatePipeline" class="text-teal-600 underline">Buat pipeline pertama</button>
            </div>

            <div class="space-y-4">
                <div v-for="pipeline in pipelines" :key="pipeline.id"
                    class="rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between p-4">
                        <div class="flex items-center gap-3 cursor-pointer" @click="expandedPipeline = expandedPipeline === pipeline.id ? null : pipeline.id">
                            <ChevronRightIcon v-if="expandedPipeline !== pipeline.id" class="h-4 w-4 text-gray-400" />
                            <ChevronDownIcon v-else class="h-4 w-4 text-gray-400" />
                            <div>
                                <div class="flex items-center gap-2">
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ pipeline.name }}</p>
                                    <span v-if="pipeline.is_default" class="rounded-full bg-teal-100 px-2 py-0.5 text-xs text-teal-700">Default</span>
                                    <span v-if="!pipeline.is_active" class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500">Inactive</span>
                                </div>
                                <div class="flex items-center gap-2 mt-0.5">
                                    <span v-if="pipeline.business_unit" class="text-xs text-gray-400">{{ pipeline.business_unit.name }}</span>
                                    <span class="text-xs text-gray-400">{{ pipeline.stages?.length ?? 0 }} stages</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-gray-400">ID: {{ pipeline.id }}</span>
                            <button @click="openCreateStage(pipeline.id)"
                                class="rounded px-2 py-1 text-xs text-teal-600 border border-teal-200 hover:bg-teal-50 dark:border-teal-900/40">
                                <PlusIcon class="inline h-3.5 w-3.5" /> Stage
                            </button>
                            <button @click="openEditPipeline(pipeline)"
                                class="rounded px-2 py-1 text-xs text-gray-500 border border-gray-200 dark:border-gray-700">
                                <PencilIcon class="inline h-3.5 w-3.5" />
                            </button>
                            <button @click="destroyPipeline(pipeline)"
                                class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                <TrashIcon class="inline h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>

                    <div v-if="expandedPipeline === pipeline.id" class="border-t border-gray-200 p-4 dark:border-gray-700">
                        <div v-if="!pipeline.stages?.length" class="rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-400 dark:border-gray-700">
                            Belum ada stage. <button @click="openCreateStage(pipeline.id)" class="text-teal-600 underline">Tambah stage</button>
                        </div>
                        <div v-else class="space-y-2">
                            <div v-for="stage in pipeline.stages" :key="stage.id"
                                class="flex items-center justify-between rounded-lg border border-gray-100 p-3 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    <span class="h-3 w-3 rounded-full flex-shrink-0" :style="{ backgroundColor: stage.color || '#94a3b8' }" />
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <p class="text-sm font-medium text-gray-800 dark:text-white">{{ stage.name }}</p>
                                            <span class="text-xs text-gray-400">({{ stage.probability }}%)</span>
                                            <span v-if="stage.is_won" class="rounded-full bg-emerald-100 px-1.5 py-0.5 text-[11px] text-emerald-700">Won</span>
                                            <span v-if="stage.is_lost" class="rounded-full bg-red-100 px-1.5 py-0.5 text-[11px] text-red-600">Lost</span>
                                            <span v-if="!stage.is_active" class="rounded-full bg-gray-100 px-1.5 py-0.5 text-[11px] text-gray-500">Inactive</span>
                                        </div>
                                        <p class="text-xs text-gray-400">ID: {{ stage.id }} · slug: {{ stage.slug }}</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <button @click="openEditStage(pipeline.id, stage)"
                                        class="rounded px-2 py-1 text-xs text-gray-500 border border-gray-200 dark:border-gray-700">
                                        <PencilIcon class="inline h-3.5 w-3.5" />
                                    </button>
                                    <button @click="destroyStage(pipeline.id, stage)"
                                        class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                        <TrashIcon class="inline h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <!-- Pipeline Modal -->
            <div v-if="showPipelineModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingPipelineId ? 'Edit Pipeline' : 'Buat Pipeline' }}</h2>
                        <button @click="showPipelineModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <form @submit.prevent="submitPipeline" class="p-6 space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Business Unit *</label>
                            <select v-model="pipelineForm.business_unit_id" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option :value="null">Pilih BU</option>
                                <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Nama Pipeline *</label>
                            <input v-model="pipelineForm.name" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Deskripsi</label>
                            <textarea v-model="pipelineForm.description" rows="2" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input type="checkbox" v-model="pipelineForm.is_default" class="rounded border-gray-300 text-teal-600" />
                                Default
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input type="checkbox" v-model="pipelineForm.is_active" class="rounded border-gray-300 text-teal-600" />
                                Active
                            </label>
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showPipelineModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                            <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                <CheckIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : (editingPipelineId ? 'Update' : 'Simpan') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Stage Modal -->
            <div v-if="showStageModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingStageId ? 'Edit Stage' : 'Tambah Stage' }}</h2>
                        <button @click="showStageModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <form @submit.prevent="submitStage" class="p-6 space-y-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Nama Stage *</label>
                            <input v-model="stageForm.name" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500">Warna</label>
                                <input v-model="stageForm.color" type="color" class="h-10 w-full rounded-lg border border-gray-300 p-1 dark:border-gray-600" />
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-gray-500">Probabilitas (%)</label>
                                <input v-model.number="stageForm.probability" type="number" min="0" max="100"
                                    class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input type="checkbox" v-model="stageForm.is_won" class="rounded border-gray-300 text-emerald-600" />
                                Ini stage Won
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input type="checkbox" v-model="stageForm.is_lost" class="rounded border-gray-300 text-red-500" />
                                Ini stage Lost
                            </label>
                            <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <input type="checkbox" v-model="stageForm.is_active" class="rounded border-gray-300 text-teal-600" />
                                Active
                            </label>
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showStageModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                            <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                <CheckIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : (editingStageId ? 'Update' : 'Simpan') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
