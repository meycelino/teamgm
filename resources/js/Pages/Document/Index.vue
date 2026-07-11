<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { PlusIcon, DocumentTextIcon, MagnifyingGlassIcon, TrashIcon, PencilIcon, LinkIcon } from '@heroicons/vue/24/outline';
import { format, parseISO } from 'date-fns';

const props = defineProps<{
    documents: any;
}>();

const search = ref('');

const filtered = computed(() =>
    props.documents.data.filter((d: any) =>
        !search.value || d.title.toLowerCase().includes(search.value.toLowerCase())
    )
);

function destroy(id: number) {
    if (!window.confirm('Hapus dokumen ini?')) return;

    router.delete(route('documents.destroy', id), { preserveScroll: true });
}

const typeColors: Record<string, string> = {
    google_drive: 'bg-blue-100 text-blue-700',
    google_docs: 'bg-indigo-100 text-indigo-700',
    google_sheets: 'bg-emerald-100 text-emerald-700',
    pdf: 'bg-red-100 text-red-700',
    image: 'bg-fuchsia-100 text-fuchsia-700',
    website: 'bg-sky-100 text-sky-700',
    github: 'bg-gray-100 text-gray-700',
    hosting: 'bg-amber-100 text-amber-700',
    design: 'bg-purple-100 text-purple-700',
    contract: 'bg-orange-100 text-orange-700',
    report: 'bg-teal-100 text-teal-700',
    other: 'bg-gray-100 text-gray-600',
};

function typeLabel(type: string) {
    return type.replace('google_', 'Google ').replace('_', ' ');
}
</script>

<template>
    <Head title="Documents" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Documents</h1>
            <Link :href="route('documents.create')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                <PlusIcon class="w-4 h-4" /> Add Document
            </Link>
        </div>

        <!-- Search -->
        <div class="relative mb-5">
            <MagnifyingGlassIcon class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" />
            <input
                v-model="search"
                type="text"
                placeholder="Cari dokumen..."
                class="w-full pl-9 pr-4 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
            />
        </div>

        <div v-if="filtered.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <DocumentTextIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">{{ search ? 'Tidak ada hasil' : 'Belum ada dokumen' }}</p>
            <Link v-if="!search" :href="route('documents.create')" class="mt-4 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg">
                + Add Document
            </Link>
        </div>

        <div v-else class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
            <div
                v-for="doc in filtered"
                :key="doc.id"
                class="flex items-start gap-4 p-4 group hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors"
            >
                <div class="w-8 h-8 flex-shrink-0 rounded-lg bg-indigo-100 flex items-center justify-center">
                    <LinkIcon class="w-4 h-4 text-indigo-600" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center gap-2 flex-wrap">
                        <a
                            v-if="doc.url"
                            :href="doc.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-sm font-medium text-gray-900 dark:text-white hover:text-indigo-600"
                        >{{ doc.title }}</a>
                        <span v-else class="text-sm font-medium text-gray-900 dark:text-white">{{ doc.title }}</span>
                        <span :class="['text-xs px-2 py-0.5 rounded-full font-medium capitalize', typeColors[doc.type] ?? 'bg-gray-100 text-gray-600']">{{ typeLabel(doc.type) }}</span>
                    </div>
                    <p v-if="doc.description" class="text-xs text-gray-500 mt-0.5 line-clamp-1">{{ doc.description }}</p>
                    <p class="text-xs text-gray-400 mt-1">
                        {{ doc.project?.name ?? 'Global' }}
                        · {{ format(parseISO(doc.created_at), 'dd MMM yyyy') }}
                    </p>
                </div>
                <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity flex-shrink-0">
                    <Link :href="route('documents.edit', doc.id)" class="p-1.5 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                        <PencilIcon class="w-4 h-4 text-gray-400" />
                    </Link>
                    <button @click="destroy(doc.id)" class="p-1.5 rounded hover:bg-red-50 dark:hover:bg-red-900/20">
                        <TrashIcon class="w-4 h-4 text-red-400" />
                    </button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
