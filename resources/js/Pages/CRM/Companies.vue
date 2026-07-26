<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    PlusIcon, PencilIcon, TrashIcon, MagnifyingGlassIcon,
    BuildingOfficeIcon, UserGroupIcon, GlobeAltIcon, ChevronDownIcon, ChevronRightIcon,
    XMarkIcon, CheckIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    companies: any;
    businessUnits: any[];
    members: any[];
    filters: Record<string, any>;
}>();

const search = ref(props.filters.search ?? '');
const statusFilter = ref(props.filters.status ?? '');
const buFilter = ref(props.filters.business_unit_id ?? '');

function applyFilter() {
    router.get(route('companies.index'), {
        search: search.value || undefined,
        status: statusFilter.value || undefined,
        business_unit_id: buFilter.value || undefined,
    }, { preserveState: true, replace: true });
}

let searchTimeout: any;
function onSearchInput() {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(applyFilter, 400);
}

const showModal = ref(false);
const editingId = ref<number | null>(null);
const saving = ref(false);
const expandedId = ref<number | null>(null);

const defaultForm = () => ({
    name: '', type: '', segment: '', industry: '', status: 'active',
    address: '', city: '', website: '', notes: '',
    internal_pic_id: null as number | null,
    business_unit_ids: [] as number[],
    tags: [] as string[],
});

const form = ref(defaultForm());

function openCreate() {
    editingId.value = null;
    form.value = defaultForm();
    showModal.value = true;
}

function openEdit(company: any) {
    editingId.value = company.id;
    form.value = {
        name: company.name ?? '',
        type: company.type ?? '',
        segment: company.segment ?? '',
        industry: company.industry ?? '',
        status: company.status ?? 'active',
        address: company.address ?? '',
        city: company.city ?? '',
        website: company.website ?? '',
        notes: company.notes ?? '',
        internal_pic_id: company.internal_pic_id ?? null,
        business_unit_ids: company.business_units?.map((b: any) => b.id) ?? [],
        tags: company.tags ?? [],
    };
    showModal.value = true;
}

function submit() {
    saving.value = true;
    const opts = { preserveScroll: true, onFinish: () => { saving.value = false; showModal.value = false; } };
    if (editingId.value) {
        router.put(route('companies.update', editingId.value), form.value, opts);
    } else {
        router.post(route('companies.store'), form.value, opts);
    }
}

function destroy(company: any) {
    if (!confirm(`Hapus perusahaan "${company.name}"?`)) return;
    router.delete(route('companies.destroy', company.id), { preserveScroll: true });
}

const statusColors: Record<string, string> = {
    active: 'bg-emerald-100 text-emerald-700',
    inactive: 'bg-gray-100 text-gray-500',
    prospect: 'bg-blue-100 text-blue-700',
    archived: 'bg-red-100 text-red-600',
};

function isUrl(str: string): boolean {
    return !!str && /^https?:\/\//.test(str);
}

const tagInput = ref('');
function addTag() {
    const t = tagInput.value.trim();
    if (t && !form.value.tags.includes(t)) form.value.tags.push(t);
    tagInput.value = '';
}
function removeTag(t: string) {
    form.value.tags = form.value.tags.filter((x: string) => x !== t);
}
</script>

<template>
    <Head title="Companies – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">Perusahaan</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Data perusahaan pelanggan dan prospek beserta kontak person.
                    </p>
                </div>
                <button @click="openCreate" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                    <PlusIcon class="h-4 w-4" /> Tambah Perusahaan
                </button>
            </div>

            <!-- Filters -->
            <div class="flex flex-wrap gap-3">
                <div class="relative flex-1 min-w-[200px]">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" />
                    <input v-model="search" @input="onSearchInput" type="text" placeholder="Cari nama, kota, industri..."
                        class="w-full rounded-lg border-gray-300 pl-9 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white" />
                </div>
                <select v-model="statusFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua Status</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="prospect">Prospect</option>
                    <option value="archived">Archived</option>
                </select>
                <select v-model="buFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                    <option value="">Semua BU</option>
                    <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                </select>
            </div>

            <!-- Table -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-900/50">
                            <tr>
                                <th class="w-8 px-4 py-3"></th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Perusahaan</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Industri</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kota</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Kontak</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Status</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">BU</th>
                                <th class="px-4 py-3"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template v-if="companies.data.length === 0">
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-sm text-gray-400">
                                        Belum ada perusahaan. <button @click="openCreate" class="text-teal-600 underline">Tambah sekarang</button>
                                    </td>
                                </tr>
                            </template>
                            <template v-for="company in companies.data" :key="company.id">
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40">
                                    <td class="px-4 py-3">
                                        <button @click="expandedId = expandedId === company.id ? null : company.id" class="text-gray-400 hover:text-gray-600">
                                            <ChevronRightIcon v-if="expandedId !== company.id" class="h-4 w-4" />
                                            <ChevronDownIcon v-else class="h-4 w-4" />
                                        </button>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2">
                                            <BuildingOfficeIcon class="h-4 w-4 flex-shrink-0 text-gray-400" />
                                            <div>
                                                <p class="font-medium text-gray-900 dark:text-white">{{ company.name }}</p>
                                                <p v-if="company.website" class="text-xs">
                                                    <a :href="company.website" target="_blank" rel="noopener noreferrer"
                                                        class="inline-flex items-center gap-1 text-teal-600 hover:underline">
                                                        <GlobeAltIcon class="h-3 w-3" />{{ company.website.replace(/^https?:\/\//, '') }}
                                                    </a>
                                                </p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ company.industry || '—' }}</td>
                                    <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-300">{{ company.city || '—' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex items-center gap-1 text-sm text-gray-600 dark:text-gray-300">
                                            <UserGroupIcon class="h-4 w-4 text-gray-400" />
                                            {{ company.contacts?.length ?? 0 }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <span :class="['rounded-full px-2 py-0.5 text-xs font-medium', statusColors[company.status] ?? 'bg-gray-100 text-gray-500']">
                                            {{ company.status }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            <span v-for="bu in company.business_units" :key="bu.id"
                                                class="rounded-full px-2 py-0.5 text-[11px] font-medium text-white"
                                                :style="{ backgroundColor: bu.color || '#14b8a6' }">
                                                {{ bu.code || bu.name }}
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center gap-2 justify-end">
                                            <button @click="openEdit(company)" class="rounded px-2 py-1 text-xs text-gray-500 hover:text-teal-600 border border-gray-200 dark:border-gray-700">
                                                <PencilIcon class="inline h-3.5 w-3.5" /> Edit
                                            </button>
                                            <button @click="destroy(company)" class="rounded px-2 py-1 text-xs text-red-500 hover:text-red-700 border border-red-200 dark:border-red-900/40">
                                                <TrashIcon class="inline h-3.5 w-3.5" />
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                <!-- Expanded contacts row -->
                                <tr v-if="expandedId === company.id">
                                    <td colspan="8" class="bg-gray-50 px-8 pb-4 pt-2 dark:bg-gray-900/30">
                                        <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-gray-400">Kontak Person</p>
                                        <div v-if="!company.contacts?.length" class="text-sm text-gray-400">Belum ada kontak.</div>
                                        <div v-else class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                                            <div v-for="c in company.contacts" :key="c.id"
                                                class="rounded-lg border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800">
                                                <p class="font-medium text-sm text-gray-900 dark:text-white">{{ c.name }}</p>
                                                <p class="text-xs text-gray-500">{{ c.position }}</p>
                                                <div class="mt-1 space-y-0.5">
                                                    <p v-if="c.whatsapp" class="text-xs">
                                                        <a :href="`https://wa.me/${c.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer"
                                                            class="text-green-600 hover:underline">
                                                            WA: {{ c.whatsapp }}
                                                        </a>
                                                    </p>
                                                    <p v-if="c.email" class="text-xs">
                                                        <a :href="`mailto:${c.email}`" class="text-teal-600 hover:underline">{{ c.email }}</a>
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <Link :href="route('companies.show', company.id)"
                                                class="text-xs text-teal-600 hover:underline">
                                                Kelola kontak &rarr;
                                            </Link>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <div v-if="companies.last_page > 1" class="flex items-center justify-between border-t border-gray-200 px-4 py-3 dark:border-gray-700">
                    <p class="text-xs text-gray-500">{{ companies.from }}–{{ companies.to }} dari {{ companies.total }}</p>
                    <div class="flex gap-2">
                        <Link v-if="companies.prev_page_url" :href="companies.prev_page_url"
                            class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">
                            &larr; Prev
                        </Link>
                        <Link v-if="companies.next_page_url" :href="companies.next_page_url"
                            class="rounded px-3 py-1 text-xs border border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300">
                            Next &rarr;
                        </Link>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Create/Edit -->
        <Teleport to="body">
            <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-2xl rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">
                            {{ editingId ? 'Edit Perusahaan' : 'Tambah Perusahaan' }}
                        </h2>
                        <button @click="showModal = false" class="text-gray-400 hover:text-gray-600">
                            <XMarkIcon class="h-5 w-5" />
                        </button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submit" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama Perusahaan *</label>
                                    <input v-model="form.name" type="text" required
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Tipe</label>
                                    <select v-model="form.type" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="">Pilih tipe</option>
                                        <option value="client">Client</option>
                                        <option value="partner">Partner</option>
                                        <option value="vendor">Vendor</option>
                                        <option value="prospect">Prospect</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="form.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="prospect">Prospect</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Industri</label>
                                    <input v-model="form.industry" type="text"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Segmen</label>
                                    <input v-model="form.segment" type="text"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Kota</label>
                                    <input v-model="form.city" type="text"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Website</label>
                                    <input v-model="form.website" type="url" placeholder="https://..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Alamat</label>
                                    <input v-model="form.address" type="text"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">PIC Internal</label>
                                    <select v-model="form.internal_pic_id" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option :value="null">Tidak ada</option>
                                        <option v-for="m in members" :key="m.id" :value="m.id">{{ m.name }}</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Business Units</label>
                                    <div class="flex flex-wrap gap-1">
                                        <label v-for="bu in businessUnits" :key="bu.id" class="flex items-center gap-1 cursor-pointer">
                                            <input type="checkbox" :value="bu.id" v-model="form.business_unit_ids" class="rounded border-gray-300 text-teal-600" />
                                            <span class="text-xs text-gray-700 dark:text-gray-300">{{ bu.name }}</span>
                                        </label>
                                    </div>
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
                                            {{ t }}
                                            <button type="button" @click="removeTag(t)"><XMarkIcon class="h-3 w-3" /></button>
                                        </span>
                                    </div>
                                    <div class="flex gap-2">
                                        <input v-model="tagInput" type="text" placeholder="Ketik tag lalu Enter"
                                            @keydown.enter.prevent="addTag"
                                            class="flex-1 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                        <button type="button" @click="addTag" class="rounded-lg bg-gray-100 px-3 py-1 text-sm text-gray-600 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200">Tambah</button>
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center justify-end gap-3 pt-2">
                                <button type="button" @click="showModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500 hover:text-gray-700">Batal</button>
                                <button type="submit" :disabled="saving"
                                    class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                    <CheckIcon class="h-4 w-4" />
                                    {{ saving ? 'Menyimpan...' : (editingId ? 'Update' : 'Simpan') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
