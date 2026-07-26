<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import {
    PlusIcon, PencilIcon, TrashIcon, XMarkIcon, CheckIcon,
    ArrowLeftIcon, GlobeAltIcon, UserGroupIcon, BuildingOfficeIcon,
} from '@heroicons/vue/24/outline';
import { autoLinkNl } from '@/utils/autoLink';

const props = defineProps<{
    company: any;
    members: any[];
    businessUnits: any[];
}>();

const showEditCompany = ref(false);
const showContactModal = ref(false);
const editingContactId = ref<number | null>(null);
const saving = ref(false);

const companyForm = ref({
    name: props.company.name ?? '',
    type: props.company.type ?? '',
    segment: props.company.segment ?? '',
    industry: props.company.industry ?? '',
    status: props.company.status ?? 'active',
    address: props.company.address ?? '',
    city: props.company.city ?? '',
    website: props.company.website ?? '',
    notes: props.company.notes ?? '',
    internal_pic_id: props.company.internal_pic_id ?? null,
    business_unit_ids: props.company.business_units?.map((b: any) => b.id) ?? [],
});

const defaultContactForm = () => ({
    name: '', position: '', whatsapp: '', phone: '',
    email: '', preferred_contact_method: '', status: 'active',
    consent_to_contact: true, notes: '',
});

const contactForm = ref(defaultContactForm());

function openContactCreate() {
    editingContactId.value = null;
    contactForm.value = defaultContactForm();
    showContactModal.value = true;
}

function openContactEdit(c: any) {
    editingContactId.value = c.id;
    contactForm.value = {
        name: c.name ?? '', position: c.position ?? '',
        whatsapp: c.whatsapp ?? '', phone: c.phone ?? '',
        email: c.email ?? '', preferred_contact_method: c.preferred_contact_method ?? '',
        status: c.status ?? 'active', consent_to_contact: c.consent_to_contact ?? true,
        notes: c.notes ?? '',
    };
    showContactModal.value = true;
}

function submitCompany() {
    saving.value = true;
    router.put(route('companies.update', props.company.id), companyForm.value, {
        preserveScroll: true,
        onFinish: () => { saving.value = false; showEditCompany.value = false; },
    });
}

function submitContact() {
    saving.value = true;
    const opts = {
        preserveScroll: true,
        onFinish: () => { saving.value = false; showContactModal.value = false; },
    };
    if (editingContactId.value) {
        router.put(route('contacts.update', { company: props.company.id, contact: editingContactId.value }), contactForm.value, opts);
    } else {
        router.post(route('contacts.store', props.company.id), contactForm.value, opts);
    }
}

function destroyContact(c: any) {
    if (!confirm(`Hapus kontak "${c.name}"?`)) return;
    router.delete(route('contacts.destroy', { company: props.company.id, contact: c.id }), { preserveScroll: true });
}
</script>

<template>
    <Head :title="`${company.name} – CRM`" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex items-center gap-3">
                <a href="/companies" class="flex items-center gap-1 text-sm text-gray-500 hover:text-teal-600">
                    <ArrowLeftIcon class="h-4 w-4" /> Kembali
                </a>
            </div>

            <!-- Company Header -->
            <div class="rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-3">
                            <BuildingOfficeIcon class="h-6 w-6 text-gray-400" />
                            <h1 class="text-xl font-bold text-gray-900 dark:text-white">{{ company.name }}</h1>
                            <span v-if="company.status" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs text-emerald-700">{{ company.status }}</span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-500 dark:text-gray-400">
                            <span v-if="company.industry">{{ company.industry }}</span>
                            <span v-if="company.city">{{ company.city }}</span>
                            <span v-if="company.type">{{ company.type }}</span>
                            <span v-if="company.website">
                                <a :href="company.website" target="_blank" rel="noopener noreferrer"
                                    class="flex items-center gap-1 text-teal-600 hover:underline">
                                    <GlobeAltIcon class="h-4 w-4" />{{ company.website.replace(/^https?:\/\//, '') }}
                                </a>
                            </span>
                        </div>
                        <div v-if="company.notes" class="mt-3 text-sm text-gray-600 dark:text-gray-300" v-html="autoLinkNl(company.notes)" />
                        <div v-if="company.business_units?.length" class="mt-3 flex flex-wrap gap-1">
                            <span v-for="bu in company.business_units" :key="bu.id"
                                class="rounded-full px-2 py-0.5 text-xs font-medium text-white"
                                :style="{ backgroundColor: bu.color || '#14b8a6' }">
                                {{ bu.code || bu.name }}
                            </span>
                        </div>
                    </div>
                    <button @click="showEditCompany = true"
                        class="flex-shrink-0 rounded-lg border border-gray-200 px-3 py-1.5 text-sm text-gray-600 hover:border-teal-300 hover:text-teal-600 dark:border-gray-700 dark:text-gray-300">
                        <PencilIcon class="inline h-4 w-4" /> Edit
                    </button>
                </div>
            </div>

            <!-- Contacts -->
            <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <UserGroupIcon class="h-5 w-5 text-gray-400" />
                        <h2 class="font-semibold text-gray-900 dark:text-white">Kontak Person</h2>
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-500 dark:bg-gray-700 dark:text-gray-400">
                            {{ company.contacts?.length ?? 0 }}
                        </span>
                    </div>
                    <button @click="openContactCreate" class="inline-flex items-center gap-1 rounded-lg bg-teal-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-700">
                        <PlusIcon class="h-4 w-4" /> Tambah Kontak
                    </button>
                </div>

                <div class="p-6">
                    <div v-if="!company.contacts?.length" class="rounded-xl border border-dashed border-gray-200 p-6 text-center text-sm text-gray-400 dark:border-gray-700">
                        Belum ada kontak. Tambah kontak person untuk perusahaan ini.
                    </div>
                    <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="c in company.contacts" :key="c.id"
                            class="rounded-xl border border-gray-100 p-4 dark:border-gray-700">
                            <div class="flex items-start justify-between">
                                <div class="min-w-0">
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ c.name }}</p>
                                    <p v-if="c.position" class="text-xs text-gray-500">{{ c.position }}</p>
                                </div>
                                <div class="flex gap-1">
                                    <button @click="openContactEdit(c)" class="rounded p-1 text-gray-400 hover:text-teal-600">
                                        <PencilIcon class="h-4 w-4" />
                                    </button>
                                    <button @click="destroyContact(c)" class="rounded p-1 text-gray-400 hover:text-red-500">
                                        <TrashIcon class="h-4 w-4" />
                                    </button>
                                </div>
                            </div>
                            <div class="mt-2 space-y-1">
                                <p v-if="c.whatsapp" class="text-xs">
                                    <a :href="`https://wa.me/${c.whatsapp.replace(/\D/g, '')}`" target="_blank" rel="noopener noreferrer"
                                        class="text-green-600 hover:underline">WA: {{ c.whatsapp }}</a>
                                </p>
                                <p v-if="c.phone" class="text-xs">
                                    <a :href="`tel:${c.phone}`" class="text-gray-600 hover:underline dark:text-gray-300">Tel: {{ c.phone }}</a>
                                </p>
                                <p v-if="c.email" class="text-xs">
                                    <a :href="`mailto:${c.email}`" class="text-teal-600 hover:underline">{{ c.email }}</a>
                                </p>
                            </div>
                            <div v-if="c.notes" class="mt-2 text-xs text-gray-500 dark:text-gray-400" v-html="autoLinkNl(c.notes)" />
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Teleport to="body">
            <!-- Edit Company Modal -->
            <div v-if="showEditCompany" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Edit Perusahaan</h2>
                        <button @click="showEditCompany = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submitCompany" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama *</label>
                                    <input v-model="companyForm.name" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Industri</label>
                                    <input v-model="companyForm.industry" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Kota</label>
                                    <input v-model="companyForm.city" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Website</label>
                                    <input v-model="companyForm.website" type="url" placeholder="https://..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="companyForm.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                        <option value="prospect">Prospect</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Notes</label>
                                    <textarea v-model="companyForm.notes" rows="3" placeholder="URL akan otomatis jadi link saat ditampilkan"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                            </div>
                            <div class="flex justify-end gap-3">
                                <button type="button" @click="showEditCompany = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                                <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                    <CheckIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : 'Update' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Contact Modal -->
            <div v-if="showContactModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
                <div class="w-full max-w-md rounded-2xl bg-white shadow-xl dark:bg-gray-800 max-h-[90vh] flex flex-col">
                    <div class="flex items-center justify-between border-b border-gray-200 px-6 py-4 dark:border-gray-700">
                        <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingContactId ? 'Edit Kontak' : 'Tambah Kontak' }}</h2>
                        <button @click="showContactModal = false"><XMarkIcon class="h-5 w-5 text-gray-400" /></button>
                    </div>
                    <div class="overflow-y-auto p-6">
                        <form @submit.prevent="submitContact" class="space-y-4">
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Nama *</label>
                                    <input v-model="contactForm.name" required class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Jabatan</label>
                                    <input v-model="contactForm.position" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Status</label>
                                    <select v-model="contactForm.status" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="active">Active</option>
                                        <option value="inactive">Inactive</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">WhatsApp</label>
                                    <input v-model="contactForm.whatsapp" type="tel" placeholder="08xx..."
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Telepon</label>
                                    <input v-model="contactForm.phone" type="tel"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Email</label>
                                    <input v-model="contactForm.email" type="email"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Preferred Contact</label>
                                    <select v-model="contactForm.preferred_contact_method" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                        <option value="">Tidak ada</option>
                                        <option value="whatsapp">WhatsApp</option>
                                        <option value="phone">Telepon</option>
                                        <option value="email">Email</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300 mt-6">
                                        <input type="checkbox" v-model="contactForm.consent_to_contact" class="rounded border-gray-300 text-teal-600" />
                                        Setuju dihubungi
                                    </label>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-gray-500">Notes</label>
                                    <textarea v-model="contactForm.notes" rows="3" placeholder="URL akan otomatis jadi link saat ditampilkan"
                                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white" />
                                </div>
                            </div>
                            <div class="flex justify-end gap-3">
                                <button type="button" @click="showContactModal = false" class="rounded-lg px-4 py-2 text-sm text-gray-500">Batal</button>
                                <button type="submit" :disabled="saving" class="inline-flex items-center gap-2 rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700 disabled:opacity-60">
                                    <CheckIcon class="h-4 w-4" />{{ saving ? 'Menyimpan...' : (editingContactId ? 'Update' : 'Simpan') }}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>
