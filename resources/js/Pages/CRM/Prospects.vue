<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon, ArrowPathIcon, XMarkIcon, CheckIcon } from '@heroicons/vue/24/outline';
import { autoLinkNl } from '@/utils/autoLink';

const props = defineProps<{
    prospects: any;
    businessUnits: any[];
    leadSources: any[];
    companies: any[];
    members: any[];
    pipelines: any[];
    filters: Record<string, any>;
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.approach_status ?? '');
const buFilter = ref(props.filters.business_unit_id ?? '');
const picFilter = ref(props.filters.pic_id ?? '');

function applyFilter() {
    router.get(route('prospects.index'), {
        search: search.value || undefined,
        approach_status: statusFilter.value || undefined,
        business_unit_id: buFilter.value || undefined,
        pic_id: picFilter.value || undefined,
    }, { preserveState: true, replace: true });
}

let st: any;
function onSearchInput() { clearTimeout(st); st = setTimeout(applyFilter, 400); }

const showModal = ref(false);
const showConvertModal = ref(false);
const editingId = ref<number | null>(null);
const convertingProspect = ref<any>(null);
const saving = ref(false);

const defaultForm = () => ({
    business_unit_id: null as number | null,
    name: '', company_id: null as number | null,
    lead_source_id: null as number | null, pic_id: null as number | null,
    segment: '', industry: '', city: '', website: '',
    contact_name: '', contact_position: '', contact_phone: '', contact_email: '',
    potential_problem: '', relevant_service: '', why_potential: '',
    source_name: '', approach_status: 'new',
    next_action: '', next_follow_up_at: '', notes: '', tags: [] as string[],
});

const form = ref(defaultForm());
const convertForm = ref({
    pipeline_id: null as number | null,
    pipeline_stage_id: null as number | null,
    title: '',
    estimated_value: null as number | null,
    expected_closing_date: '',
});

const pipelinesForConvert = computed(() => {
    const businessUnitId = convertingProspect.value?.business_unit_id;

    return props.pipelines.filter((pipeline: any) => !businessUnitId || pipeline.business_unit_id === businessUnitId);
});

const selectedConvertPipeline = computed(() => {
    return props.pipelines.find((pipeline: any) => pipeline.id === convertForm.value.pipeline_id);
});

function openCreate() { editingId.value = null; form.value = defaultForm(); showModal.value = true; }

function openEdit(p: any) {
    editingId.value = p.id;
    form.value = {
        business_unit_id: p.business_unit_id,
        name: p.name ?? '', company_id: p.company_id ?? null,
        lead_source_id: p.lead_source_id ?? null, pic_id: p.pic_id ?? null,
        segment: p.segment ?? '', industry: p.industry ?? '', city: p.city ?? '', website: p.website ?? '',
        contact_name: p.contact_name ?? '', contact_position: p.contact_position ?? '',
        contact_phone: p.contact_phone ?? '', contact_email: p.contact_email ?? '',
        potential_problem: p.potential_problem ?? '', relevant_service: p.relevant_service ?? '',
        why_potential: p.why_potential ?? '', source_name: p.source_name ?? '',
        approach_status: p.approach_status ?? 'new',
        next_action: p.next_action ?? '',
        next_follow_up_at: p.next_follow_up_at ? p.next_follow_up_at.substring(0, 16) : '',
        notes: p.notes ?? '', tags: p.tags ?? [],
    };
    showModal.value = true;
}

function openConvert(p: any) {
    convertingProspect.value = p;
    const pipeline = props.pipelines.find((item: any) => item.business_unit_id === p.business_unit_id) ?? props.pipelines[0] ?? null;
    const stage = pipeline?.stages?.[0] ?? null;

    convertForm.value = {
        pipeline_id: pipeline?.id ?? null,
        pipeline_stage_id: stage?.id ?? null,
        title: `Opportunity dari ${p.name}`,
        estimated_value: null,
        expected_closing_date: '',
    };
    showConvertModal.value = true;
}

function submit() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showModal.value = false; } };
    editingId.value
        ? router.put(route('prospects.update', editingId.value), form.value, opts)
        : router.post(route('prospects.store'), form.value, opts);
}

function submitConvert() {
    if (!convertForm.value.pipeline_id) return;

    saving.value = true;
    router.post(route('prospects.convert', convertingProspect.value.id), convertForm.value, {
        onFinish: () => { saving.value = false; showConvertModal.value = false; },
    });
}

function destroy(p: any) {
    if (!confirm(`Hapus prospect "${p.name}"?`)) return;
    router.delete(route('prospects.destroy', p.id), { preserveScroll: true });
}

const statusColors: Record<string, string> = {
    new: 'bg-blue-100 text-blue-700',
    approaching: 'bg-amber-100 text-amber-700',
    interested: 'bg-violet-100 text-violet-700',
    not_interested: 'bg-gray-100 text-gray-500',
    converted: 'bg-emerald-100 text-emerald-700',
};

const tagInput = ref('');
function addTag() { const t = tagInput.value.trim(); if (t && !form.value.tags.includes(t)) form.value.tags.push(t); tagInput.value = ''; }
function removeTag(t: string) { form.value.tags = form.value.tags.filter((x: string) => x !== t); }
</script>

<template>
    <Head title="Prospects – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Prospects</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Target outbound yang sedang di-approach.</p>
                </div>
                <button @click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                    <PlusIcon class="h-4 w-4" /> Tambah Prospect
                </button>
            </div>

            <div class="flex flex-wrap gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input v-model="search" @input="onSearchInput" placeholder="Cari nama, kontak, kota..."
                        class="w-full rounded-lg border-gray-300 pl-9 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                </div>
                <select v-model="statusFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="new">New</option>
                    <option value="approaching">Approaching</option>
                    <option value="interested">Interested</option>
                    <option value="not_interested">Not Interested</option>
                    <option value="converted">Converted</option>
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

            <div class="space-y-3">
                <div v-if="prospects.data.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-8 text-center text-sm text-gray-400 dark:border-gray-700">
                    Belum ada prospect. <button @click="openCreate" class="text-teal-600 underline">Tambah sekarang</button>
                </div>

                <div v-for="p in prospects.data" :key="p.id"
                    class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ p.name }}</p>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', statusColors[p.approach_status] ?? 'bg-gray-100 text-gray-500']">
                                    {{ p.approach_status }}
                                </span>
                                <span v-if="p.business_unit" class="rounded-full px-2 py-0.5 text-xs font-medium text-white"
                                    :style="{ backgroundColor: p.business_unit.color || '#14b8a6' }">
                                    {{ p.business_unit.code || p.business_unit.name }}
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span v-if="p.city">{{ p.city }}</span>
                                <span v-if="p.industry">{{ p.industry }}</span>
                                <span v-if="p.contact_name">Kontak: {{ p.contact_name }} {{ p.contact_position ? `(${p.contact_position})` : '' }}</span>
                                <span v-if="p.contact_phone">
                                    <a :href="`https://wa.me/${p.contact_phone.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer"
                                        class="text-green-600 hover:underline">{{ p.contact_phone }}</a>
                                </span>
                                <span v-if="p.contact_email">
                                    <a :href="`mailto:${p.contact_email}`" class="text-teal-600 hover:underline">{{ p.contact_email }}</a>
                                </span>
                                <span v-if="p.website">
                                    <a :href="p.website" target="_blank" rel="noopener noreferrer" class="text-teal-600 hover:underline">{{ p.website.replace(/^https?:\/\//, '') }}</a>
                                </span>
                                <span v-if="p.pic">PIC: {{ p.pic.name }}</span>
                            </div>

                            <div v-if="p.potential_problem" class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                                <span class="font-medium text-xs text-gray-400 uppercase tracking-wider">Potensi Masalah: </span>
                                <span v-html="autoLinkNl(p.potential_problem)" />
                            </div>
                            <div v-if="p.next_action" class="mt-1 text-xs text-indigo-600 dark:text-indigo-400">Next: {{ p.next_action }}</div>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-2">
                            <button v-if="p.approach_status !== 'converted'"
                                @click="openConvert(p)"
                                class="rounded px-2 py-1 text-xs text-violet-600 hover:text-violet-800 border border-violet-200 dark:border-violet-900/40">
                                <ArrowPathIcon class="inline h-3.5 w-3.5" /> Konversi
                            </button>
                            <button @click="openEdit(p)" class="rounded px-2 py-1 text-xs text-gray-500 hover:text-teal-600 border border-gray-200 dark:border-gray-700">
                                <PencilIcon class="inline h-3.5 w-3.5" /> Edit
                            </button>
                            <button @click="destroy(p)" class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                <TrashIcon class="inline h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="prospects.last_page > 1" class="flex items-center justify-between">
                <p class="text-xs text-gray-500">{{ prospects.from }}–{{ prospects.to }} dari {{ prospects.total }}</p>
                <div class="flex gap-2">
                    <Link v-if="prospects.prev_page_url" :href="prospects.prev_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr;</Link>
                    <Link v-if="prospects.next_page_url" :href="prospects.next_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&rarr;</Link>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingId ? 'Edit Prospect' : 'Tambah Prospect' }}</h2>
                        <button @click="showModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama Prospect/Perusahaan *</label>
                                    <input v-model="form.name" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Business Unit *</label>
                                    <select v-model="form.business_unit_id" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Pilih BU</option>
                                        <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status Pendekatan</label>
                                    <select v-model="form.approach_status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="new">New</option>
                                        <option value="approaching">Approaching</option>
                                        <option value="interested">Interested</option>
                                        <option value="not_interested">Not Interested</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Kota</label>
                                    <input v-model="form.city" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Industri</label>
                                    <input v-model="form.industry" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Website</label>
                                    <input v-model="form.website" type="url" placeholder="https://..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama Kontak</label>
                                    <input v-model="form.contact_name" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Jabatan Kontak</label>
                                    <input v-model="form.contact_position" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">HP/WA Kontak</label>
                                    <input v-model="form.contact_phone" type="tel" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Email Kontak</label>
                                    <input v-model="form.contact_email" type="email" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">PIC</label>
                                    <select v-model="form.pic_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Lead Source</label>
                                    <select v-model="form.lead_source_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="ls in leadSources" :key="ls.id" :value="ls.id">{{ ls.name }}</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Potensi Masalah</label>
                                    <textarea v-model="form.potential_problem" rows="2" placeholder="URL akan otomatis jadi link saat ditampilkan"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Layanan yang Relevan</label>
                                    <textarea v-model="form.relevant_service" rows="2"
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
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Notes</label>
                                    <textarea v-model="form.notes" rows="3"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Tags</label>
                                    <div class="flex flex-wrap gap-1 mb-1">
                                        <span v-for="t in form.tags" :key="t" class="flex items-center gap-1 rounded-full bg-teal-100 px-2 py-0.5 text-xs text-teal-700">
                                            {{ t }}<button type="button" @click="removeTag(t)"><XMarkIcon class="h-3 w-3" /></button>
                                        </span>
                                    </div>
                                    <div class="flex gap-2">
                                        <input v-model="tagInput" @keydown.enter.prevent="addTag" placeholder="Tambah tag"
                                            class="flex-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                        <button type="button" @click="addTag" class="rounded-lg bg-gray-100 px-3 py-1 text-sm text-gray-600 dark:bg-gray-700 dark:text-gray-200">+</button>
                                    </div>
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

            <div v-if="showConvertModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Konversi Prospect ke Opportunity</h2>
                        <button @click="showConvertModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <form @submit.prevent="submitConvert" class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">Prospect: <strong class="text-gray-800 dark:text-white">{{ convertingProspect?.name }}</strong></p>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Judul Opportunity *</label>
                            <input v-model="convertForm.title" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Estimasi Nilai (Rp)</label>
                            <input v-model.number="convertForm.estimated_value" type="number" min="0"
                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Pipeline *</label>
                            <select v-model.number="convertForm.pipeline_id" required
                                @change="convertForm.pipeline_stage_id = selectedConvertPipeline?.stages?.[0]?.id ?? null"
                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option :value="null" disabled>Pilih pipeline</option>
                                <option v-for="pipeline in pipelinesForConvert" :key="pipeline.id" :value="pipeline.id">
                                    {{ pipeline.name }}
                                </option>
                            </select>
                            <p v-if="pipelinesForConvert.length === 0" class="mt-1 text-xs text-red-500">
                                Belum ada pipeline aktif untuk business unit ini.
                            </p>
                        </div>
                        <div v-if="selectedConvertPipeline?.stages?.length">
                            <label class="mb-1 block text-xs font-medium text-gray-500">Stage Awal</label>
                            <select v-model.number="convertForm.pipeline_stage_id"
                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                <option :value="null">Tanpa stage</option>
                                <option v-for="stage in selectedConvertPipeline.stages" :key="stage.id" :value="stage.id">
                                    {{ stage.name }}
                                </option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Expected Closing</label>
                            <input v-model="convertForm.expected_closing_date" type="date"
                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showConvertModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                            <button type="submit" :disabled="saving || !convertForm.pipeline_id" class="rounded-lg bg-violet-600 px-4 py-2 text-sm font-medium text-white hover:bg-violet-700 disabled:opacity-60">
                                {{ saving ? 'Memproses...' : 'Konversi' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
