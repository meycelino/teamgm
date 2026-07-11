<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PlusIcon, StarIcon, PencilIcon, TrashIcon, ArrowsUpDownIcon, GlobeAltIcon, BuildingOfficeIcon, FolderIcon } from '@heroicons/vue/24/outline';
import { StarIcon as StarSolidIcon } from '@heroicons/vue/24/solid';
import draggable from 'vuedraggable';

const props = defineProps<{
    shortcuts: any[];
    scope: string;
}>();

const localShortcuts = ref([...props.shortcuts]);

const scopeOptions = [
    { value: 'personal',  label: 'Personal',   icon: GlobeAltIcon },
    { value: 'workspace', label: 'Workspace',  icon: BuildingOfficeIcon },
];

function toggleFavorite(id: number) {
    router.post(route('shortcuts.toggle-favorite', id), {}, { preserveScroll: true });
}

function destroy(id: number) {
    router.delete(route('shortcuts.destroy', id), { preserveScroll: true });
}

function onReorder() {
    const ids = localShortcuts.value.map((s) => s.id);
    router.post(route('shortcuts.reorder'), { ids }, { preserveScroll: true });
}

function getIconStyle(shortcut: any) {
    if (shortcut.color) return { color: shortcut.color };
    return {};
}
</script>

<template>
    <Head title="Shortcuts" />
    <AppLayout>
        <div class="flex items-center justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Shortcuts</h1>
            <Link :href="route('shortcuts.create')" class="flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                <PlusIcon class="w-4 h-4" /> Add Shortcut
            </Link>
        </div>

        <!-- Scope Filter -->
        <div class="flex gap-2 mb-5">
            <Link
                v-for="opt in scopeOptions"
                :key="opt.value"
                :href="route('shortcuts.index', { scope: opt.value })"
                :class="[
                    'flex items-center gap-1.5 px-3 py-1.5 text-sm rounded-lg border transition-colors',
                    scope === opt.value
                        ? 'bg-indigo-600 text-white border-indigo-600'
                        : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'
                ]"
            >
                <component :is="opt.icon" class="w-4 h-4" />
                {{ opt.label }}
            </Link>
        </div>

        <div v-if="localShortcuts.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <GlobeAltIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Belum ada shortcut</p>
            <Link :href="route('shortcuts.create')" class="mt-4 px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-lg">
                + Add Shortcut
            </Link>
        </div>

        <draggable
            v-else
            v-model="localShortcuts"
            item-key="id"
            handle=".drag-handle"
            @end="onReorder"
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3"
        >
            <template #item="{ element: shortcut }">
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 group hover:shadow-md transition-shadow">
                    <div class="flex items-start justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="drag-handle cursor-grab text-gray-300 hover:text-gray-400">
                                <ArrowsUpDownIcon class="w-4 h-4" />
                            </span>
                            <span v-if="shortcut.icon" class="text-xl" :style="getIconStyle(shortcut)">{{ shortcut.icon }}</span>
                        </div>
                        <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                            <button @click="toggleFavorite(shortcut.id)" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                                <StarSolidIcon v-if="shortcut.is_favorite" class="w-4 h-4 text-amber-400" />
                                <StarIcon v-else class="w-4 h-4 text-gray-400" />
                            </button>
                            <Link :href="route('shortcuts.edit', shortcut.id)" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                                <PencilIcon class="w-4 h-4 text-gray-400" />
                            </Link>
                            <button @click="destroy(shortcut.id)" class="p-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20">
                                <TrashIcon class="w-4 h-4 text-red-400" />
                            </button>
                        </div>
                    </div>
                    <a :href="shortcut.url" target="_blank" rel="noopener noreferrer" class="block">
                        <p class="text-sm font-semibold text-gray-900 dark:text-white hover:text-indigo-600 transition-colors">{{ shortcut.name }}</p>
                        <p v-if="shortcut.description" class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ shortcut.description }}</p>
                        <p class="text-xs text-indigo-500 mt-1.5 truncate">{{ shortcut.url }}</p>
                    </a>
                </div>
            </template>
        </draggable>
    </AppLayout>
</template>
