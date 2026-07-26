<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon, CheckCircleIcon, XMarkIcon, CheckIcon, ClockIcon } from '@heroicons/vue/24/outline';
import { autoLinkNl } from '@/utils/autoLink';

const props = defineProps<{
    followUps: any;
    businessUnits: any[];
    companies: any[];
    leads: any[];
    opportunities: any[];
    members: any[];
    counts: Record<string, number>;
    filters: Record<string, any>;
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const periodFilter = ref(props.filters.period ?? '');
const buFilter = ref(props.filters.business_unit_id ?? '');
const picFilter = ref(props.filters.pic_id ?? '');

function applyFilter() {
    router.get(route('follow-ups.index'), {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        period: periodFilter.value || undefined,
        business_unit_id: buFilter.value || undefined,
        pic_id: picFilter.value || undefined,
    }, { preserveState: true, replace: true });
}

let st: any;
function onSearchInput() { clearTimeout(st); st = setTimeout(applyFilter, 400); }

const showModal = ref(false);
const showCompleteModal = ref(false);
const editingId = ref<number | null>(null);
const completingFollowUp = ref<any>(null);
const saving = ref(false);
const completionNote = ref('');

const defaultForm = () => ({
    title: '', due_date: '',
    business_unit_id: null as number | null,
    company_id: null as number | null, lead_id: null as number | null,
    opportunity_id: null as number | null, pic_id: null as number | null,
    priority: 'medium', channel: '', description: '', status: 'scheduled',
});

const form = ref(defaultForm());

function openCreate() { editingId.value = null; form.value = defaultForm(); showModal.value = true; }

function openEdit(fu: any) {
    editingId.value = fu.id;
    form.value = {
        title: fu.title ?? '',
        due_date: fu.due_date ? fu.due_date.substring(0, 16) : '',
        business_unit_id: fu.business_unit_id ?? null,
        company_id: fu.company_id ?? null,
        lead_id: fu.lead_id ?? null,
        opportunity_id: fu.opportunity_id ?? null,
        pic_id: fu.pic_id ?? null,
        priority: fu.priority ?? 'medium',
        channel: fu.channel ?? '',
        description: fu.description ?? '',
        status: fu.status ?? 'scheduled',
    };
    showModal.value = true;
}

function openComplete(fu: any) {
    completingFollowUp.value = fu;
    completionNote.value = '';
    showCompleteModal.value = true;
}

function submit() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showModal.value = false; } };
    editingId.value
        ? router.put(route('follow-ups.update', editingId.value), form.value, opts)
        : router.post(route('follow-ups.store'), form.value, opts);
}

function submitComplete() {
    saving.value = true;
    router.post(route('follow-ups.complete', completingFollowUp.value.id), { completion_note: completionNote.value }, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; showCompleteModal.value = false; },
    });
}

function destroy(fu: any) {
    if (!confirm(`Hapus follow-up "${fu.title}"?`)) return;
    router.delete(route('follow-ups.destroy', fu.id), { preserveScroll: true });
}

const statusColors: Record<string, string> = {
    scheduled: 'bg-blue-100 text-blue-700',
    done: 'bg-emerald-100 text-emerald-700',
    cancelled: 'bg-gray-100 text-gray-500',
};

const priorityColors: Record<string, string> = {
    low: 'bg-gray-100 text-gray-500',
    medium: 'bg-amber-100 text-amber-600',
    high: 'bg-red-100 text-red-600',
};

function isOverdue(fu: any): boolean {
    return fu.status !== 'done' && fu.status !== 'cancelled' && new Date(fu.due_date) < new Date();
}

function formatDate(d: string): string {
    if (!d) return '—';
    return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
}
</script>

<template>
    <Head title="Follow-ups – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Follow-ups</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Jadwal tindak lanjut kepada leads, prospects, dan opportunities.</p>
                </div>
                <button @click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                    <PlusIcon class="h-4 w-4" /> Tambah Follow-up
                </button>
            </div>

            <!-- Quick count chips -->
            <div class="flex flex-wrap gap-2">
                <button @click="periodFilter = 'today'; applyFilter()"
                    :class="['rounded-full px-3 py-1.5 text-xs font-medium transition', periodFilter === 'today' ? 'bg-amber-500 text-white' : 'bg-white ring-1 ring-gray-200 text-gray-600 hover:ring-amber-300 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300']">
                    Hari ini ({{ counts.today }})
                </button>
                <button @click="periodFilter = 'overdue'; applyFilter()"
                    :class="['rounded-full px-3 py-1.5 text-xs font-medium transition', periodFilter === 'overdue' ? 'bg-red-500 text-white' : 'bg-white ring-1 ring-gray-200 text-gray-600 hover:ring-red-300 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300']">
                    Overdue ({{ counts.overdue }})
                </button>
                <button @click="periodFilter = 'upcoming'; applyFilter()"
                    :class="['rounded-full px-3 py-1.5 text-xs font-medium transition', periodFilter === 'upcoming' ? 'bg-blue-500 text-white' : 'bg-white ring-1 ring-gray-200 text-gray-600 hover:ring-blue-300 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300']">
                    7 Hari Ke Depan ({{ counts.upcoming }})
                </button>
                <button v-if="periodFilter" @click="periodFilter = ''; applyFilter()"
                    class="rounded-full px-3 py-1.5 text-xs font-medium bg-white ring-1 ring-gray-200 text-gray-500 hover:ring-gray-400 dark:bg-gray-800 dark:ring-gray-700 dark:text-gray-300">
                    <XMarkIcon class="inline h-3 w-3" /> Clear filter
                </button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input v-model="search" @input="onSearchInput" placeholder="Cari judul..."
                        class="w-full rounded-lg border-gray-300 pl-9 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                </div>
                <select v-model="statusFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="scheduled">Scheduled</option>
                    <option value="done">Done</option>
                    <option value="cancelled">Cancelled</option>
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

            <!-- List -->
            <div class="space-y-3">
                <div v-if="followUps.data.length === 0" class="rounded-2xl border border-dashed border-gray-200 p-8 text-center text-sm text-gray-400 dark:border-gray-700">
                    Tidak ada follow-up.
                </div>

                <div v-for="fu in followUps.data" :key="fu.id"
                    :class="['rounded-2xl border bg-white p-4 dark:bg-gray-800', isOverdue(fu) ? 'border-red-200 dark:border-red-900/40' : 'border-gray-200 dark:border-gray-700']">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p :class="['font-semibold', fu.status === 'done' ? 'line-through text-gray-400' : 'text-gray-900 dark:text-white']">
                                    {{ fu.title }}
                                </p>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', statusColors[fu.status] ?? 'bg-gray-100 text-gray-500']">
                                    {{ fu.status }}
                                </span>
                                <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', priorityColors[fu.priority] ?? 'bg-gray-100 text-gray-500']">
                                    {{ fu.priority }}
                                </span>
                                <span v-if="isOverdue(fu)" class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-medium text-red-600">Overdue</span>
                            </div>

                            <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500 dark:text-gray-400">
                                <span class="flex items-center gap-1">
                                    <ClockIcon class="h-3.5 w-3.5" />{{ formatDate(fu.due_date) }}
                                </span>
                                <span v-if="fu.channel">Channel: {{ fu.channel }}</span>
                                <span v-if="fu.company">{{ fu.company.name }}</span>
                                <span v-if="fu.lead">Lead: {{ fu.lead.name }}</span>
                                <span v-if="fu.opportunity">Opp: {{ fu.opportunity.title }}</span>
                                <span v-if="fu.pic">PIC: {{ fu.pic.name }}</span>
                                <span v-if="fu.business_unit" class="rounded-full px-1.5 py-0.5 text-white text-[11px]"
                                    :style="{ backgroundColor: fu.business_unit.color || '#14b8a6' }">
                                    {{ fu.business_unit.code || fu.business_unit.name }}
                                </span>
                            </div>

                            <div v-if="fu.description" class="mt-2 text-sm text-gray-600 dark:text-gray-300" v-html="autoLinkNl(fu.description)" />
                            <div v-if="fu.completion_note" class="mt-2 rounded-lg bg-emerald-50 p-2 text-xs text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Catatan: {{ fu.completion_note }}
                            </div>
                        </div>
                        <div class="flex flex-shrink-0 items-center gap-2">
                            <button v-if="fu.status === 'scheduled'" @click="openComplete(fu)"
                                class="rounded px-2 py-1 text-xs text-emerald-600 border border-emerald-200 hover:bg-emerald-50 dark:border-emerald-900/40">
                                <CheckCircleIcon class="inline h-3.5 w-3.5" /> Selesai
                            </button>
                            <button @click="openEdit(fu)" class="rounded px-2 py-1 text-xs text-gray-500 border border-gray-200 dark:border-gray-700">
                                <PencilIcon class="inline h-3.5 w-3.5" /> Edit
                            </button>
                            <button @click="destroy(fu)" class="rounded px-2 py-1 text-xs text-red-500 border border-red-200 dark:border-red-900/40">
                                <TrashIcon class="inline h-3.5 w-3.5" />
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div v-if="followUps.last_page > 1" class="flex items-center justify-between">
                <p class="text-xs text-gray-500">{{ followUps.from }}–{{ followUps.to }} dari {{ followUps.total }}</p>
                <div class="flex gap-2">
                    <Link v-if="followUps.prev_page_url" :href="followUps.prev_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&larr;</Link>
                    <Link v-if="followUps.next_page_url" :href="followUps.next_page_url" class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">&rarr;</Link>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingId ? 'Edit Follow-up' : 'Tambah Follow-up' }}</h2>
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
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Tanggal & Waktu *</label>
                                    <input v-model="form.due_date" type="datetime-local" required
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
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Channel</label>
                                    <select v-model="form.channel" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="">Pilih channel</option>
                                        <option value="whatsapp">WhatsApp</option>
                                        <option value="phone">Telepon</option>
                                        <option value="email">Email</option>
                                        <option value="meeting">Meeting</option>
                                        <option value="visit">Kunjungan</option>
                                        <option value="other">Lainnya</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="form.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="scheduled">Scheduled</option>
                                        <option value="done">Done</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Business Unit</label>
                                    <select v-model="form.business_unit_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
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
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Perusahaan</label>
                                    <select v-model="form.company_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="c in companies" :key="c.id" :value="c.id">{{ c.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Lead</label>
                                    <select v-model="form.lead_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="l in leads" :key="l.id" :value="l.id">{{ l.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Opportunity</label>
                                    <select v-model="form.opportunity_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="o in opportunities" :key="o.id" :value="o.id">{{ o.title }}</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Deskripsi</label>
                                    <textarea v-model="form.description" rows="3" placeholder="URL akan otomatis jadi link saat ditampilkan"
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

            <div v-if="showCompleteModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Tandai Selesai</h2>
                        <button @click="showCompleteModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <form @submit.prevent="submitComplete" class="p-6 space-y-4">
                        <p class="text-sm text-gray-500">Follow-up: <strong class="text-gray-800 dark:text-white">{{ completingFollowUp?.title }}</strong></p>
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500">Catatan Hasil (opsional)</label>
                            <textarea v-model="completionNote" rows="3" placeholder="Apa hasilnya?"
                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                        </div>
                        <div class="flex justify-end gap-3">
                            <button type="button" @click="showCompleteModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                            <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 disabled:opacity-60">
                                <CheckCircleIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : 'Selesai' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
