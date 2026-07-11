<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { MagnifyingGlassIcon, FolderIcon, CheckCircleIcon, BookmarkIcon, DocumentTextIcon } from '@heroicons/vue/24/outline';
import { useDebounceFn } from '@vueuse/core';

const props = defineProps<{
    query: string;
    results: {
        projects: any[];
        tasks: any[];
        shortcuts: any[];
        documents: any[];
    } | null;
}>();

const q = ref(props.query ?? '');

const doSearch = useDebounceFn(() => {
    if (q.value.length >= 2) {
        router.get(route('search'), { q: q.value }, { preserveState: true, replace: true });
    }
}, 350);

watch(q, doSearch);

const totalCount = () =>
    (props.results?.projects.length ?? 0) +
    (props.results?.tasks.length ?? 0) +
    (props.results?.shortcuts.length ?? 0) +
    (props.results?.documents.length ?? 0);
</script>

<template>
    <Head title="Search" />
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-4">Search</h1>

            <!-- Search Input -->
            <div class="relative mb-6">
                <MagnifyingGlassIcon class="w-5 h-5 absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400" />
                <input
                    v-model="q"
                    type="text"
                    autofocus
                    placeholder="Cari project, task, shortcut, dokumen..."
                    class="w-full pl-10 pr-4 py-3 border border-gray-300 dark:border-gray-600 rounded-xl text-sm focus:ring-2 focus:ring-indigo-500 focus:border-transparent dark:bg-gray-700 dark:text-white"
                />
            </div>

            <!-- Empty state before search -->
            <div v-if="!results" class="flex flex-col items-center justify-center py-16 text-gray-400">
                <MagnifyingGlassIcon class="w-12 h-12 mb-3" />
                <p class="text-sm">Ketik minimal 2 karakter untuk mencari</p>
            </div>

            <!-- No results -->
            <div v-else-if="totalCount() === 0" class="flex flex-col items-center justify-center py-16 text-gray-400">
                <p class="text-sm">Tidak ada hasil untuk "<strong class="text-gray-600">{{ query }}</strong>"</p>
            </div>

            <!-- Results -->
            <div v-else class="space-y-6">
                <!-- Projects -->
                <div v-if="results.projects.length">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2 flex items-center gap-1.5">
                        <FolderIcon class="w-4 h-4" /> Projects ({{ results.projects.length }})
                    </h2>
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        <a v-for="p in results.projects" :key="p.id" :href="route('projects.show', p.id)" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <div class="w-3 h-3 rounded-full" :style="{ backgroundColor: p.cover_color || '#6366f1' }" />
                            <span class="text-sm text-gray-900 dark:text-white">{{ p.name }}</span>
                        </a>
                    </div>
                </div>

                <!-- Tasks -->
                <div v-if="results.tasks.length">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2 flex items-center gap-1.5">
                        <CheckCircleIcon class="w-4 h-4" /> Tasks ({{ results.tasks.length }})
                    </h2>
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        <a v-for="t in results.tasks" :key="t.id" :href="route('tasks.show', t.id)" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <span class="text-sm text-gray-900 dark:text-white">{{ t.title }}</span>
                            <span class="text-xs text-gray-400 ml-auto">{{ t.project?.name }}</span>
                        </a>
                    </div>
                </div>

                <!-- Shortcuts -->
                <div v-if="results.shortcuts.length">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2 flex items-center gap-1.5">
                        <BookmarkIcon class="w-4 h-4" /> Shortcuts ({{ results.shortcuts.length }})
                    </h2>
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        <a v-for="s in results.shortcuts" :key="s.id" :href="s.url" target="_blank" rel="noopener" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <span v-if="s.icon" class="text-lg">{{ s.icon }}</span>
                            <span class="text-sm text-gray-900 dark:text-white">{{ s.name }}</span>
                            <span class="text-xs text-indigo-500 ml-auto truncate max-w-[200px]">{{ s.url }}</span>
                        </a>
                    </div>
                </div>

                <!-- Documents -->
                <div v-if="results.documents.length">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2 flex items-center gap-1.5">
                        <DocumentTextIcon class="w-4 h-4" /> Documents ({{ results.documents.length }})
                    </h2>
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 divide-y divide-gray-100 dark:divide-gray-700">
                        <a v-for="d in results.documents" :key="d.id" :href="d.url ?? route('documents.show', d.id)" target="_blank" rel="noopener" class="flex items-center gap-3 p-3 hover:bg-gray-50 dark:hover:bg-gray-800">
                            <span class="text-sm text-gray-900 dark:text-white">{{ d.name }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
