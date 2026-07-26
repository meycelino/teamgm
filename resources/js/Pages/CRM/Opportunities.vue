<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon, XMarkIcon, CheckIcon, LinkIcon } from '@heroicons/vue/24/outline';
import { autoLinkNl } from '@/utils/autoLink';

const props = defineProps<{
    opportunities: any;
    pipelines: any[];
    businessUnits: any[];
    companies: any[];
    leadSources: any[];
    members: any[];
    filters: Record<string, any>;
    selectedPipelineId: number;
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const buFilter = ref(props.filters.business_unit_id ?? '');
const picFilter = ref(props.filters.pic_id ?? '');
const pipelineId = ref(props.filters.pipeline_id ?? props.selectedPipelineId);
const viewMode = ref<'kanban' | 'list'>('kanban');

function applyFilter() {
    router.get(route('opportunities.index'), {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        business_unit_id: buFilter.value || undefined,
        pic_id: picFilter.value || undefined,
        pipeline_id: pipelineId.value || undefined,
    }, { preserveState: true, replace: true });
}

let st: any;
function onSearchInput() { clearTimeout(st); st = setTimeout(applyFilter, 400); }

const activePipeline = computed(() => props.pipelines.find(p => p.id === Number(pipelineId.value)));

const opportunitiesByStage = computed(() => {
    const stages: Record<number, any[]> = {};
    if (activePipeline.value) {
        for (const stage of activePipeline.value.stages) {
            stages[stage.id] = [];
        }
        stages[0] = []; // unassigned
    }
    for (const opp of props.opportunities.data) {
        const sid = opp.pipeline_stage_id ?? 0;
        if (stages[sid] !== undefined) stages[sid].push(opp);
        else if (stages[0] !== undefined) stages[0].push(opp);
    }
    return stages;
});

const showModal = ref(false);
const editingId = ref<number | null>(null);
const saving = ref(false);

const defaultForm = () => ({
    business_unit_id: null as number | null,
    pipeline_id: null as number | null,
    pipeline_stage_id: null as number | null,
    title: '', company_id: null as number | null, contact_id: null as number | null,
    pic_id: null as number | null, lead_source_id: null as number | null,
    service_name: '', need_description: '',
    estimated_value: null as number | null, estimated_gross_profit: null as number | null,
    probability: null as number | null, expected_closing_date: '',
    priority: 'medium', next_action: '', next_follow_up_at: '',
    proposal_url: '', competitor: '', notes: '', status: 'open', lost_reason: '',
});

const form = ref(defaultForm());

const stagesForForm = computed(() => {
    const p = props.pipelines.find((x: any) => x.id === form.value.pipeline_id);
    return p?.stages ?? [];
});

function openCreate() { editingId.value = null; form.value = defaultForm(); form.value.pipeline_id = Number(pipelineId.value) || null; showModal.value = true; }

function openEdit(opp: any) {
    editingId.value = opp.id;
    form.value = {
        business_unit_id: opp.business_unit_id,
        pipeline_id: opp.pipeline_id,
        pipeline_stage_id: opp.pipeline_stage_id ?? null,
        title: opp.title ?? '',
        company_id: opp.company_id ?? null,
        contact_id: opp.contact_id ?? null,
        pic_id: opp.pic_id ?? null,
        lead_source_id: opp.lead_source_id ?? null,
        service_name: opp.service_name ?? '',
        need_description: opp.need_description ?? '',
        estimated_value: opp.estimated_value ?? null,
        estimated_gross_profit: opp.estimated_gross_profit ?? null,
        probability: opp.probability ?? null,
        expected_closing_date: opp.expected_closing_date ?? '',
        priority: opp.priority ?? 'medium',
        next_action: opp.next_action ?? '',
        next_follow_up_at: opp.next_follow_up_at ? opp.next_follow_up_at.substring(0, 16) : '',
        proposal_url: opp.proposal_url ?? '',
        competitor: opp.competitor ?? '',
        notes: opp.notes ?? '',
        status: opp.status ?? 'open',
        lost_reason: opp.lost_reason ?? '',
    };
    showModal.value = true;
}

function submit() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showModal.value = false; } };
    editingId.value
        ? router.put(route('opportunities.update', editingId.value), form.value, opts)
        : router.post(route('opportunities.store'), form.value, opts);
}

function destroy(opp: any) {
    if (!confirm(`Hapus opportunity "${opp.title}"?`)) return;
    router.delete(route('opportunities.destroy', opp.id), { preserveScroll: true });
}

async function moveStage(oppId: number, stageId: number) {
    await router.post(route('opportunities.move-stage', oppId), { pipeline_stage_id: stageId }, { preserveScroll: true });
}

function formatCurrency(v: any) {
    if (!v) return '—';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v);
}

const statusColors: Record<string, string> = {
    open: 'bg-blue-100 text-blue-700',
    won: 'bg-emerald-100 text-emerald-700',
    lost: 'bg-red-100 text-red-600',
};

const priorityColors: Record<string, string> = {
    low: 'bg-gray-100 text-gray-500',
    medium: 'bg-amber-100 text-amber-600',
    high: 'bg-red-100 text-red-600',
};

const draggingOpp = ref<any>(null);
function onDragStart(opp: any) { draggingOpp.value = opp; }
function onDragOver(e: DragEvent) { e.preventDefault(); }
function onDrop(stageId: number) {
    if (draggingOpp.value && draggingOpp.value.pipeline_stage_id !== stageId) {
        moveStage(draggingOpp.value.id, stageId);
    }
    draggingOpp.value = null;
}
</script>

<template>
    <Head title="Opportunities – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Opportunities</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Pipeline peluang penjualan dan progres deal.</p>
                </div>
                <div class="flex items-center gap-2">
                    <div class="flex rounded-lg border border-gray-200 overflow-hidden dark:border-gray-700">
                        <button @click="viewMode = 'kanban'" :class="['px-3 py-1.5 text-xs font-medium transition', viewMode === 'kanban' ? 'bg-teal-600 text-white' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700']">Kanban</button>
                        <button @click="viewMode = 'list'" :class="['px-3 py-1.5 text-xs font-medium transition', viewMode === 'list' ? 'bg-teal-600 text-white' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700']">List</button>
                    </div>
                    <button @click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                        <PlusIcon class="h-4 w-4" /> Tambah
                    </button>
                </div>
            </div>

            <!-- Pipeline selector -->
            <div v-if="pipelines.length" class="flex flex-wrap gap-2">
                <button v-for="p in pipelines" :key="p.id"
                    @click="pipelineId = p.id; applyFilter()"
                    :class="['rounded-full px-3 py-1.5 text-xs font-medium transition', Number(pipelineId) === p.id ? 'bg-teal-600 text-white' : 'bg-white ring-1 ring-gray-200 text-gray-600 hover:ring-teal-300 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300']">
                    {{ p.name }}
                    <span class="ml-1 opacity-60">{{ p.business_unit?.code }}</span>
                </button>
            </div>

            <!-- Additional filters -->
            <div class="flex flex-wrap gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input v-model="search" @input="onSearchInput" placeholder="Cari judul, layanan..."
                        class="w-full rounded-lg border-gray-300 pl-9 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                </div>
                <select v-model="statusFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="open">Open</option>
                    <option value="won">Won</option>
                    <option value="lost">Lost</option>
                </select>
                <select v-model="buFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua BU</option>
                    <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                </select>
                <select v-model="picFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua PIC</option>
                    <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                </select>
            </div>

            <!-- Kanban View -->
            <div v-if="viewMode === 'kanban' && activePipeline" class="overflow-x-auto pb-4">
                <div class="flex gap-4 min-w-max">
                    <div v-for="stage in activePipeline.stages" :key="stage.id"
                        class="w-72 flex-shrink-0"
                        @dragover="onDragOver" @drop="onDrop(stage.id)">
                        <div class="mb-3 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full" :style="{ backgroundColor: stage.color || '#94a3b8' }" />
                                <span class="text-sm font-semibold text-gray-700 dark:text-gray-200">{{ stage.name }}</span>
                            </div>
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-300">
                                {{ (opportunitiesByStage[stage.id] ?? []).length }}
                            </span>
                        </div>
                        <div class="space-y-2 min-h-[100px] rounded-xl bg-gray-50 p-2 dark:bg-gray-900/30">
                            <div v-if="!(opportunitiesByStage[stage.id] ?? []).length" class="rounded-lg border border-dashed border-gray-200 p-3 text-xs text-center text-gray-400 dark:border-gray-700">
                                Drop di sini
                            </div>
                            <div v-for="opp in (opportunitiesByStage[stage.id] ?? [])" :key="opp.id"
                                draggable="true"
                                @dragstart="onDragStart(opp)"
                                class="cursor-grab rounded-xl bg-white p-3 shadow-sm border border-gray-100 dark:bg-gray-800 dark:border-gray-700 hover:shadow-md transition">
                                <div class="flex items-start justify-between gap-1">
                                    <p class="text-sm font-medium text-gray-900 dark:text-white leading-tight">{{ opp.title }}</p>
                                    <button @click="openEdit(opp)" class="text-gray-400 hover:text-teal-600 flex-shrink-0">
                                        <PencilIcon class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                                <p v-if="opp.company" class="mt-1 text-xs text-gray-500">{{ opp.company.name }}</p>
                                <p v-if="opp.estimated_value" class="mt-1 text-xs font-semibold text-teal-700 dark:text-teal-400">{{ formatCurrency(opp.estimated_value) }}</p>
                                <div class="mt-2 flex items-center justify-between gap-1">
                                    <span v-if="opp.pic" class="text-[11px] text-gray-400">{{ opp.pic.name }}</span>
                                    <span :class="['rounded-full px-1.5 py-0.5 text-[11px]', priorityColors[opp.priority] ?? 'bg-gray-100 text-gray-500']">{{ opp.priority }}</span>
                                </div>
                                <div v-if="opp.proposal_url" class="mt-1">
                                    <a :href="opp.proposal_url" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-[11px] text-teal-600 hover:underline">
                                        <LinkIcon class="h-3 w-3" /> Proposal
                                    </a>
                                </div>
                                <!-- Quick move stage -->
                                <select
                                    :value="opp.pipeline_stage_id"
                                    @change="e => moveStage(opp.id, Number((e.target as HTMLSelectElement).value))"
                                    class="mt-2 w-full rounded border border-gray-200 text-[11px] text-gray-500 py-0.5 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">
                                    <option v-for="s in activePipeline.stages" :key="s.id" :value="s.id">{{ s.name }}</option>
                                </select>
                            </div>
                        </div>
                        <p class="mt-2 text-right text-xs text-gray-400">
                            Total: {{ formatCurrency((opportunitiesByStage[stage.id] ?? []).reduce((sum: number, o: any) => sum + (Number(o.estimated_value) || 0), 0)) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div v-if="viewMode === 'list'" class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Opportunity</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Stage</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nilai</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">PIC</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Closing</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-if="opportunities.data.length === 0">
                                <td colspan="7" class="px-4 py-8 text-center text-sm text-gray-400">Belum ada opportunity.</td>
                            </tr>
                            <tr v-for="opp in opportunities.data" :key="opp.id" class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                <td class="px-4 py-3">
                                    <p class="font-medium text-gray-900 dark:text-white">{{ opp.title }}</p>
                                    <p v-if="opp.company" class="text-xs text-gray-500">{{ opp.company.name }}</p>
                                    <div v-if="opp.proposal_url" class="mt-0.5">
                                        <a :href="opp.proposal_url" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 text-xs text-teal-600 hover:underline">
                                            <LinkIcon class="h-3 w-3" /> Proposal
                                        </a>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div v-if="opp.pipeline_stage" class="flex items-center gap-1.5">
                                        <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: opp.pipeline_stage.color || '#94a3b8' }" />
                                        <span class="text-sm text-gray-600 dark:text-gray-300">{{ opp.pipeline_stage.name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-sm font-semibold text-teal-700 dark:text-teal-400">{{ formatCurrency(opp.estimated_value) }}</td>
                                <td class="px-4 py-3">
                                    <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', statusColors[opp.status] ?? 'bg-gray-100 text-gray-500']">{{ opp.status }}</span>
                                </td>
                                <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ opp.pic?.name ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ opp.expected_closing_date ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-2 justify-end">
                                        <button @click="openEdit(opp)" class="rounded px-2 py-1 text-xs text-gray-500 border border-gray-200 dark:border-gray-700">
                                            <PencilIcon class="inline h-3.5 w-3.5" />
                                        </button>
                                        <button @click="destroy(opp)" class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                            <TrashIcon class="inline h-3.5 w-3.5" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="opportunities.last_page > 1" class="flex items-center justify-between border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                    <p class="text-xs text-gray-500">{{ opportunities.from }}–{{ opportunities.to }} dari {{ opportunities.total }}</p>
                    <div class="flex gap-2">
                        <Link v-if="opportunities.prev_page_url" :href="opportunities.prev_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr;</Link>
                        <Link v-if="opportunities.next_page_url" :href="opportunities.next_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&rarr;</Link>
                    </div>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingId ? 'Edit Opportunity' : 'Tambah Opportunity' }}</h2>
                        <button @click="showModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Judul *</label>
                                    <input v-model="form.title" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Business Unit *</label>
                                    <select v-model="form.business_unit_id" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Pilih BU</option>
                                        <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Pipeline *</label>
                                    <select v-model="form.pipeline_id" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Pilih Pipeline</option>
                                        <option v-for="p in pipelines" :key="p.id" :value="p.id">{{ p.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Stage</label>
                                    <select v-model="form.pipeline_stage_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Pilih Stage</option>
                                        <option v-for="s in stagesForForm" :key="s.id" :value="s.id">{{ s.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="form.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="open">Open</option>
                                        <option value="won">Won</option>
                                        <option value="lost">Lost</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Perusahaan</label>
                                    <select v-model="form.company_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">PIC</label>
                                    <select v-model="form.pic_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama Layanan</label>
                                    <input v-model="form.service_name" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Estimasi Nilai (Rp)</label>
                                    <input v-model.number="form.estimated_value" type="number" min="0"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Est. Gross Profit (Rp)</label>
                                    <input v-model.number="form.estimated_gross_profit" type="number" min="0"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Probabilitas (%)</label>
                                    <input v-model.number="form.probability" type="number" min="0" max="100"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Prioritas</label>
                                    <select v-model="form.priority" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="low">Low</option>
                                        <option value="medium">Medium</option>
                                        <option value="high">High</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Expected Closing</label>
                                    <input v-model="form.expected_closing_date" type="date"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">URL Proposal</label>
                                    <input v-model="form.proposal_url" type="url" placeholder="https://..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Deskripsi Kebutuhan</label>
                                    <textarea v-model="form.need_description" rows="3" placeholder="URL akan otomatis jadi link saat ditampilkan"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Next Action</label>
                                    <textarea v-model="form.next_action" rows="2"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Follow-up Berikutnya</label>
                                    <input v-model="form.next_follow_up_at" type="datetime-local"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Kompetitor</label>
                                    <input v-model="form.competitor" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div v-if="form.status === 'lost'" class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Alasan Lost</label>
                                    <textarea v-model="form.lost_reason" rows="2"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Notes</label>
                                    <textarea v-model="form.notes" rows="3" placeholder="Catatan tambahan..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                            </div>
                            <div class="flex justify-end gap-3 pt-2">
                                <button type="button" @click="showModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                                <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                    <CheckIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : (editingId ? 'Update' : 'Simpan') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
