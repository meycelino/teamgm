<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { DocumentTextIcon, LinkIcon } from '@heroicons/vue/24/outline';
import { format, parseISO } from 'date-fns';

const props = defineProps<{
    document: any;
}>();

function typeLabel(type: string) {
    return type.replace('google_', 'Google ').replace(/_/g, ' ');
}
</script>

<template>
    <Head :title="document.name" />
    <AppLayout>
        <div class="max-w-2xl mx-auto">
            <div class="flex items-center gap-4 mb-6">
                <button @click="$inertia.visit(route('documents.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ document.name }}</h1>
            </div>

            <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 space-y-5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center">
                        <DocumentTextIcon class="w-5 h-5 text-indigo-600" />
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-900 dark:text-white capitalize">{{ typeLabel(document.type) }}</p>
                        <p class="text-xs text-gray-400">{{ format(parseISO(document.created_at), 'dd MMM yyyy') }}</p>
                    </div>
                </div>

                <p v-if="document.description" class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ document.description }}</p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div>
                        <p class="text-xs text-gray-500">Project</p>
                        <p class="font-medium text-gray-900 dark:text-white">{{ document.project?.name ?? 'Global' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Owner</p>
                        <p class="font-medium text-gray-900 dark:text-white">{{ document.user?.name ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Akses</p>
                        <p class="font-medium text-gray-900 dark:text-white capitalize">{{ document.access_status?.replace('_', ' ') }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-500">Folder</p>
                        <p class="font-medium text-gray-900 dark:text-white">{{ document.folder ?? '-' }}</p>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <Link :href="route('documents.edit', document.id)" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Edit</Link>
                    <a
                        :href="document.url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center gap-2 px-4 py-2 text-sm font-medium bg-indigo-600 text-white rounded-lg"
                    >
                        <LinkIcon class="w-4 h-4" />
                        Buka dokumen
                    </a>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
