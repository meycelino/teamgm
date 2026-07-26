<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon,
    ArrowPathIcon, XMarkIcon, CheckIcon, FireIcon,
} from '@heroicons/vue/24/outline';
import { autoLinkNl } from '@/utils/autoLink';

const props = defineProps<{
    leads: any;
    businessUnits: any[];
    leadSources: any[];
    companies: any[];
    members: any[];
    pipelines: any[];
    filters: Record<string, any>;
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const buFilter = ref(props.filters.business_unit_id ?? '');
const tempFilter = ref(props.filters.temperature ?? '');
const picFilter = ref(props.filters.pic_id ?? '');

function applyFilter() {
    router.get(route('leads.index'), {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        business_unit_id: buFilter.value || undefined,
        temperature: tempFilter.value || undefined,
        pic_id: picFilter.value || undefined,
    }, { preserveState: true, replace: true });
}

let st: any;
function onSearchInput() { clearTimeout(st); st = setTimeout(applyFilter, 400); }

const showModal = ref(false);
const showConvertModal = ref(false);
const editingId = ref<number | null>(null);
const convertingLead = ref<any>(null);
const saving = ref(false);

const defaultForm = () => ({
    business_unit_id: null as number | null,
    name: '', company_id: null as number | null, contact_id: null as number | null,
    lead_source_id: null as number | null, pic_id: null as number | null,
    whatsapp: '', email: '', need_type: '', need_description: '',
    estimated_budget: null as number | null, urgency: '', temperature: 'warm',
    status: 'new', next_action: '', next_follow_up_at: '', notes: '', tags: [] as string[],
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
    const businessUnitId = convertingLead.value?.business_unit_id;

    return props.pipelines.filter((pipeline: any) => !businessUnitId || pipeline.business_unit_id === businessUnitId);
});

const selectedConvertPipeline = computed(() => {
    return props.pipelines.find((pipeline: any) => pipeline.id === convertForm.value.pipeline_id);
});

function openCreate() {
    editingId.value = null;
    form.value = defaultForm();
    showModal.value = true;
}

function openEdit(lead: any) {
    editingId.value = lead.id;
    form.value = {
        business_unit_id: lead.business_unit_id,
        name: lead.name ?? '',
        company_id: lead.company_id ?? null,
        contact_id: lead.contact_id ?? null,
        lead_source_id: lead.lead_source_id ?? null,
        pic_id: lead.pic_id ?? null,
        whatsapp: lead.whatsapp ?? '',
        email: lead.email ?? '',
        need_type: lead.need_type ?? '',
        need_description: lead.need_description ?? '',
        estimated_budget: lead.estimated_budget ?? null,
        urgency: lead.urgency ?? '',
        temperature: lead.temperature ?? 'warm',
        status: lead.status ?? 'new',
        next_action: lead.next_action ?? '',
        next_follow_up_at: lead.next_follow_up_at ? lead.next_follow_up_at.substring(0, 16) : '',
        notes: lead.notes ?? '',
        tags: lead.tags ?? [],
    };
    showModal.value = true;
}

function openConvert(lead: any) {
    convertingLead.value = lead;
    const pipeline = props.pipelines.find((item: any) => item.business_unit_id === lead.business_unit_id) ?? props.pipelines[0] ?? null;
    const stage = pipeline?.stages?.[0] ?? null;

    convertForm.value = {
        pipeline_id: pipeline?.id ?? null,
        pipeline_stage_id: stage?.id ?? null,
        title: `Opportunity dari ${lead.name}`,
        estimated_value: lead.estimated_budget ?? null,
        expected_closing_date: '',
    };
    showConvertModal.value = true;
}

function submit() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showModal.value = false; } };
    if (editingId.value) {
        router.put(route('leads.update', editingId.value), form.value, opts);
    } else {
        router.post(route('leads.store'), form.value, opts);
    }
}

function submitConvert() {
    if (!convertForm.value.pipeline_id) return;

    saving.value = true;
    router.post(route('leads.convert', convertingLead.value.id), convertForm.value, {
        onFinish: () => { saving.value = false; showConvertModal.value = false; },
    });
}

function destroy(lead: any) {
    if (!confirm(`Hapus lead "${lead.name}"?`)) return;
    router.delete(route('leads.destroy', lead.id), { preserveScroll: true });
}

const statusColors: Record<string, string> = {
    new: 'bg-blue-100 text-blue-700',
    contacted: 'bg-yellow-100 text-yellow-700',
    qualified: 'bg-violet-100 text-violet-700',
    disqualified: 'bg-gray-100 text-gray-500',
    converted: 'bg-emerald-100 text-emerald-700',
};

const tempColors: Record<string, string> = {
    hot: 'bg-red-100 text-red-600',
    warm: 'bg-amber-100 text-amber-600',
    cold: 'bg-sky-100 text-sky-600',
};

const tagInput = ref('');
function addTag() {
    const t = tagInput.value.trim();
    if (t && !form.value.tags.includes(t)) form.value.tags.push(t);
    tagInput.value = '';
}
function removeTag(t: string) { form.value.tags = form.value.tags.filter((x: string) => x !== t); }

function formatCurrency(v: any) {
    if (!v) return '—';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(v);
}
</script>

<template>
    <Head title="Leads – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Leads</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Calon pelanggan inbound yang membutuhkan tindak lanjut.
                    </p>
                </div>
                <button @click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                    <PlusIcon class="h-4 w-4" /> Tambah Lead
                </button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input v-model="search" @input="onSearchInput" type="text" placeholder="Cari nama, email, WA..."
                        class="w-full rounded-lg border-gray-300 pl-9 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                </div>
                <select v-model="statusFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="new">New</option>
                    <option value="contacted">Contacted</option>
                    <option value="qualified">Qualified</option>
                    <option value="disqualified">Disqualified</option>
                    <option value="converted">Converted</option>
                </select>
                <select v-model="tempFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Suhu</option>
                    <option value="hot">Hot</option>
                    <option value="warm">Warm</option>
                    <option value="cold">Cold</option>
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

            <!-- Cards -->
            <div class="space-y-3">
                <div v-if="leads.data.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-8 text-center text-sm text-gray-400 dark:border-gray-700">
                    Belum ada lead. <button @click="openCreate" class="text-teal-600 underline">Tambah sekarang</button>
                </div>

                <div v-for="lead in leads.data" :key="lead.id"
                    class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-gray-900 dark:text-white">{{ lead.name }}</p>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', statusColors[lead.status] ?? 'bg-gray-100 text-gray-500']">
                                    {{ lead.status }}
                                </span>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', tempColors[lead.temperature] ?? 'bg-gray-100 text-gray-500']">
                                    <FireIcon class="inline h-3 w-3" /> {{ lead.temperature }}
                                </span>
                                <span v-if="lead.business_unit" class="rounded-full px-2 py-0.5 text-xs font-medium text-white"
                                    :style="{ backgroundColor: lead.business_unit.color || '#14b8a6' }">
                                    {{ lead.business_unit.code || lead.business_unit.name }}
                                </span>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span v-if="lead.company">{{ lead.company.name }}</span>
                                <span v-if="lead.whatsapp">
                                    <a :href="`https://wa.me/${lead.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer"
                                        class="text-green-600 hover:underline">WA: {{ lead.whatsapp }}</a>
                                </span>
                                <span v-if="lead.email">
                                    <a :href="`mailto:${lead.email}`" class="text-teal-600 hover:underline">{{ lead.email }}</a>
                                </span>
                                <span v-if="lead.pic">PIC: {{ lead.pic.name }}</span>
                                <span v-if="lead.estimated_budget">Budget: {{ formatCurrency(lead.estimated_budget) }}</span>
                            </div>

                            <div v-if="lead.need_description" class="mt-2 text-sm text-gray-600 dark:text-gray-300"
                                v-html="autoLinkNl(lead.need_description)" />

                            <div v-if="lead.next_action" class="mt-2 text-xs text-indigo-600 dark:text-indigo-400">
                                Next: {{ lead.next_action }}
                            </div>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-2">
                            <button v-if="lead.status !== 'converted'"
                                @click="openConvert(lead)"
                                class="rounded px-2 py-1 text-xs text-violet-600 hover:text-violet-800 border border-violet-200 dark:border-violet-900/40">
                                <ArrowPathIcon class="inline h-3.5 w-3.5" /> Konversi
                            </button>
                            <button @click="openEdit(lead)" class="rounded px-2 py-1 text-xs text-gray-500 hover:text-teal-600 border border-gray-200 dark:border-gray-700">
                                <PencilIcon class="inline h-3.5 w-3.5" /> Edit
                            </button>
                            <button @click="destroy(lead)" class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                <TrashIcon class="inline h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pagination -->
            <div v-if="leads.last_page > 1" class="flex items-center justify-between">
                <p class="text-xs text-gray-500">{{ leads.from }}–{{ leads.to }} dari {{ leads.total }}</p>
                <div class="flex gap-2">
                    <Link v-if="leads.prev_page_url" :href="leads.prev_page_url"
                        class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr; Prev</Link>
                    <Link v-if="leads.next_page_url" :href="leads.next_page_url"
                        class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">Next &rarr;</Link>
                </div>
            </div>
        </div>

        <!-- Modal Create/Edit -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingId ? 'Edit Lead' : 'Tambah Lead' }}</h2>
                        <button @click="showModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama Lead *</label>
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
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="form.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="new">New</option>
                                        <option value="contacted">Contacted</option>
                                        <option value="qualified">Qualified</option>
                                        <option value="disqualified">Disqualified</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Temperature</label>
                                    <select v-model="form.temperature" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="hot">Hot</option>
                                        <option value="warm">Warm</option>
                                        <option value="cold">Cold</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">WhatsApp</label>
                                    <input v-model="form.whatsapp" type="tel" placeholder="08xx..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Email</label>
                                    <input v-model="form.email" type="email"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Perusahaan</label>
                                    <select v-model="form.company_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Lead Source</label>
                                    <select v-model="form.lead_source_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="ls in leadSources" :key="ls.id" :value="ls.id">{{ ls.name }}</option>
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
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Jenis Kebutuhan</label>
                                    <input v-model="form.need_type" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Estimasi Budget (Rp)</label>
                                    <input v-model.number="form.estimated_budget" type="number" min="0"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Urgensi</label>
                                    <select v-model="form.urgency" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="">Pilih urgensi</option>
                                        <option value="immediate">Segera</option>
                                        <option value="this_month">Bulan ini</option>
                                        <option value="this_quarter">Kuartal ini</option>
                                        <option value="flexible">Fleksibel</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Deskripsi Kebutuhan</label>
                                    <textarea v-model="form.need_description" rows="3" placeholder="Tulis deskripsi... URL seperti https://... akan otomatis jadi link"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Next Action</label>
                                    <textarea v-model="form.next_action" rows="2" placeholder="Apa langkah selanjutnya..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Follow-up Berikutnya</label>
                                    <input v-model="form.next_follow_up_at" type="datetime-local"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Notes</label>
                                    <textarea v-model="form.notes" rows="3" placeholder="Catatan tambahan..."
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
                                        <input v-model="tagInput" type="text" placeholder="Tambah tag" @keydown.enter.prevent="addTag"
                                            class="flex-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                        <button type="button" @click="addTag" class="rounded-lg bg-gray-100 px-3 py-1 text-sm text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">+</button>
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

            <!-- Convert Modal -->
            <div v-if="showConvertModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Konversi Lead ke Opportunity</h2>
                        <button @click="showConvertModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <form @submit.prevent="submitConvert" class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">Lead: <strong class="text-gray-800 dark:text-white">{{ convertingLead?.name }}</strong></p>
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
