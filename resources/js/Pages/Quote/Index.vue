<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { PencilSquareIcon, TrashIcon, PlusIcon, XMarkIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    quotes: any[];
    migrationMissing?: boolean;
}>();

const editingId = ref<number | null>(null);

const form = useForm({
    content: '',
    author: '',
    is_active: true,
    sort_order: 0,
});

const isEditing = computed(() => editingId.value !== null);

function resetForm() {
    editingId.value = null;
    form.reset();
    form.clearErrors();
    form.is_active = true;
    form.sort_order = props.quotes.length;
}

function startCreate() {
    resetForm();
}

function startEdit(quote: any) {
    editingId.value = quote.id;
    form.content = quote.content ?? '';
    form.author = quote.author ?? '';
    form.is_active = Boolean(quote.is_active);
    form.sort_order = Number(quote.sort_order ?? 0);
    form.clearErrors();
}

function submit() {
    if (isEditing.value) {
        form.put(route('quotes.update', { quote: editingId.value as number }), {
            preserveScroll: true,
            onSuccess: () => resetForm(),
        });
        return;
    }

    form.post(route('quotes.store'), {
        preserveScroll: true,
        onSuccess: () => resetForm(),
    });
}

function destroyQuote(quote: any) {
    if (!window.confirm(`Hapus quote ini?\n\n"${quote.content}"`)) return;

    router.delete(route('quotes.destroy', quote.id), {
        preserveScroll: true,
        onSuccess: () => {
            if (editingId.value === quote.id) {
                resetForm();
            }
        },
    });
}

startCreate();
</script>

<template>
    <Head title="Quote Manager" />
    <AppLayout>
        <div class="mb-6 flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Quote Manager</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Kelola quote harian yang tampil di dashboard.
                </p>
            </div>
            <button
                type="button"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700"
                @click="startCreate"
            >
                <PlusIcon class="h-4 w-4" />
                Quote Baru
            </button>
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-5">
            <section class="xl:col-span-2 rounded-xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="font-semibold text-gray-900 dark:text-white">
                        {{ isEditing ? 'Edit Quote' : 'Tambah Quote' }}
                    </h2>
                    <button
                        v-if="isEditing"
                        type="button"
                        class="rounded-lg p-1 text-gray-400 hover:bg-gray-100 hover:text-gray-600 dark:hover:bg-gray-700"
                        @click="resetForm"
                    >
                        <XMarkIcon class="h-5 w-5" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submit">
                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Isi Quote</label>
                        <textarea
                            v-model="form.content"
                            rows="5"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Tulis quote..."
                        />
                        <p v-if="form.errors.content" class="mt-1 text-xs text-red-600">{{ form.errors.content }}</p>
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Author</label>
                        <input
                            v-model="form.author"
                            type="text"
                            class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            placeholder="Nama author"
                        />
                        <p v-if="form.errors.author" class="mt-1 text-xs text-red-600">{{ form.errors.author }}</p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Urutan</label>
                            <input
                                v-model.number="form.sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                            />
                            <p v-if="form.errors.sort_order" class="mt-1 text-xs text-red-600">{{ form.errors.sort_order }}</p>
                        </div>

                        <label class="flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-200">
                            <input v-model="form.is_active" type="checkbox" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            Aktifkan quote
                        </label>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <button
                            type="button"
                            class="rounded-lg px-4 py-2 text-sm text-gray-600 hover:text-gray-800 dark:text-gray-300 dark:hover:text-white"
                            @click="resetForm"
                        >
                            Reset
                        </button>
                        <button
                            type="submit"
                            class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                            :disabled="form.processing"
                        >
                            {{ form.processing ? 'Menyimpan...' : (isEditing ? 'Update Quote' : 'Simpan Quote') }}
                        </button>
                    </div>
                </form>
            </section>

            <section class="xl:col-span-3 rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Daftar Quote</h2>
                    <span class="text-xs text-gray-400">{{ quotes.length }} item</span>
                </div>

                <div v-if="migrationMissing" class="px-5 py-10 text-sm text-amber-700">
                    Tabel quotes belum tersedia. Jalankan `php artisan migrate` lalu `php artisan db:seed --class=DatabaseSeeder`.
                </div>

                <div v-else-if="quotes.length === 0" class="px-5 py-10 text-sm text-gray-500">
                    Belum ada quote.
                </div>

                <div v-else class="divide-y divide-gray-100 dark:divide-gray-700">
                    <div v-for="quote in quotes" :key="quote.id" class="px-5 py-4">
                        <div class="flex items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <div class="mb-2 flex items-center gap-2">
                                    <span :class="['rounded px-2 py-0.5 text-[11px] font-medium', quote.is_active ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500']">
                                        {{ quote.is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                    <span class="text-[11px] text-gray-400">Urutan {{ quote.sort_order }}</span>
                                </div>
                                <p class="text-sm leading-6 text-gray-900 dark:text-white">{{ quote.content }}</p>
                                <p class="mt-2 text-xs text-gray-400">{{ quote.author || 'Tanpa author' }}</p>
                            </div>

                            <div class="flex items-center gap-1">
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-indigo-600 dark:hover:bg-gray-700"
                                    @click="startEdit(quote)"
                                >
                                    <PencilSquareIcon class="h-4 w-4" />
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg p-2 text-gray-500 hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/20"
                                    @click="destroyQuote(quote)"
                                >
                                    <TrashIcon class="h-4 w-4" />
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
