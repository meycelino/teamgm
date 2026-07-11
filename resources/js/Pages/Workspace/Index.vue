<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { PlusIcon, BuildingOfficeIcon, CheckIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    workspaces: any[];
    currentWorkspaceId: number | null;
}>();

function switchWorkspace(id: number) {
    router.post(route('workspaces.switch', id));
}
</script>

<template>
    <Head title="Workspaces" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Workspaces</h1>
            <Link
                :href="route('workspaces.create')"
                class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg"
            >
                <PlusIcon class="w-4 h-4" /> New Workspace
            </Link>
        </div>

        <div v-if="workspaces.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <BuildingOfficeIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Belum ada workspace</p>
            <Link :href="route('workspaces.create')" class="mt-4 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg">
                + Buat Workspace
            </Link>
        </div>

        <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            <div
                v-for="ws in workspaces"
                :key="ws.id"
                class="bg-white dark:bg-gray-800 rounded-xl border-2 p-5 flex flex-col gap-3 transition-shadow hover:shadow-md"
                :class="ws.id === currentWorkspaceId ? 'border-indigo-500' : 'border-gray-200 dark:border-gray-700'"
            >
                <div class="flex items-start justify-between">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-indigo-600 flex items-center justify-center text-white font-bold text-sm">
                            {{ ws.name.charAt(0).toUpperCase() }}
                        </div>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">{{ ws.name }}</h3>
                            <p class="text-xs text-gray-500">{{ ws.members_count }} members</p>
                        </div>
                    </div>
                    <span v-if="ws.id === currentWorkspaceId" class="flex items-center gap-1 text-xs text-indigo-600 font-medium">
                        <CheckIcon class="w-3.5 h-3.5" /> Aktif
                    </span>
                </div>
                <p v-if="ws.description" class="text-sm text-gray-500 line-clamp-2">{{ ws.description }}</p>
                <div class="flex gap-2 mt-auto pt-2">
                    <button
                        v-if="ws.id !== currentWorkspaceId"
                        @click="switchWorkspace(ws.id)"
                        class="flex-1 px-3 py-1.5 text-xs font-medium border border-indigo-500 text-indigo-600 rounded-lg hover:bg-indigo-50 transition-colors"
                    >
                        Aktifkan
                    </button>
                    <Link
                        :href="route('workspaces.show', ws.id)"
                        class="flex-1 px-3 py-1.5 text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg hover:bg-gray-200 text-center transition-colors"
                    >
                        Settings
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
