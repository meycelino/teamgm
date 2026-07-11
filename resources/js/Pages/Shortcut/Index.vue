<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import { PlusIcon, StarIcon, PencilIcon, TrashIcon, ArrowsUpDownIcon, GlobeAltIcon, BuildingOfficeIcon, FolderIcon, MagnifyingGlassIcon } from '@heroicons/vue/24/outline';
import { StarIcon as StarSolidIcon } from '@heroicons/vue/24/solid';
import draggable from 'vuedraggable';

const props = defineProps<{
    shortcuts: any[];
    scope: string;
    filters: {
        q?: string | null;
        category?: string | null;
        status?: string | null;
    };
    categories: string[];
}>();

const localShortcuts = ref([...props.shortcuts]);
const search = ref(props.filters?.q ?? '');
const category = ref(props.filters?.category ?? '');
const status = ref(props.filters?.status ?? 'all');
const reordering = ref(false);
const dashboardToggling = ref<number | null>(null);

const scopeOptions = [
    { value: 'personal',  label: 'Personal',   icon: GlobeAltIcon },
    { value: 'workspace', label: 'Workspace',  icon: BuildingOfficeIcon },
    { value: 'project',   label: 'Project',    icon: FolderIcon },
];

watch(() => props.shortcuts, (next) => {
    localShortcuts.value = [...next];
});

async function toggleFavorite(shortcut: any) {
    const response = await window.axios.post(route('shortcuts.toggle-favorite', shortcut.id));
    shortcut.is_favorite = response.data.is_favorite;
}

async function toggleDashboard(shortcut: any) {
    dashboardToggling.value = shortcut.id;

    try {
        const response = await window.axios.patch(route('shortcuts.toggle-dashboard', shortcut.id));
        shortcut.show_on_dashboard = response.data.show_on_dashboard;
    } finally {
        dashboardToggling.value = null;
    }
}

function destroy(id: number) {
    if (!window.confirm('Hapus shortcut ini?')) return;

    router.delete(route('shortcuts.destroy', id), { preserveScroll: true });
}

async function onReorder() {
    reordering.value = true;
    const ids = localShortcuts.value.map((s) => s.id);
    try {
        await window.axios.post(route('shortcuts.reorder'), { ids });
    } finally {
        reordering.value = false;
    }
}

function getIconStyle(shortcut: any) {
    if (shortcut.color) return { color: shortcut.color };
    return {};
}

function applyFilters() {
    router.get(route('shortcuts.index'), {
        scope: props.scope,
        q: search.value || undefined,
        category: category.value || undefined,
        status: status.value === 'all' ? undefined : status.value,
    }, {
        preserveState: true,
        replace: true,
    });
}
</script>

<template>
    <Head title="Shortcut Manager" />
    <AppLayout>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Shortcut Manager</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Tambah, edit, nonaktifkan, urutkan, atau hapus shortcut layanan.</p>
            </div>
            <Link :href="route('shortcuts.create', { scope })" class="flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                <PlusIcon class="w-4 h-4" /> Add Shortcut
            </Link>
        </div>

        <div class="flex flex-col gap-3 mb-5 lg:flex-row lg:items-center lg:justify-between">
            <!-- Scope Filter -->
            <div class="flex gap-2 overflow-x-auto">
                <Link
                    v-for="opt in scopeOptions"
                    :key="opt.value"
                    :href="route('shortcuts.index', { scope: opt.value, q: search || undefined, category: category || undefined, status: status === 'all' ? undefined : status })"
                    :class="[
                        'flex items-center gap-1.5 px-3 py-1.5 text-sm rounded-lg border transition-colors whitespace-nowrap',
                        scope === opt.value
                            ? 'bg-indigo-600 text-white border-indigo-600'
                            : 'border-gray-200 dark:border-gray-600 text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-gray-700'
                    ]"
                >
                    <component :is="opt.icon" class="w-4 h-4" />
                    {{ opt.label }}
                </Link>
            </div>

            <form @submit.prevent="applyFilters" class="flex flex-col sm:flex-row gap-2 lg:w-[680px]">
                <div class="relative flex-1">
                    <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                    <input
                        v-model="search"
                        type="text"
                        placeholder="Cari shortcut..."
                        class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                    />
                </div>
                <select v-model="category" @change="applyFilters" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                    <option value="">Semua kategori</option>
                    <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
                </select>
                <select v-model="status" @change="applyFilters" class="px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                    <option value="all">Semua status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </form>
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
                <div :class="[
                    'bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-md transition-shadow',
                    !shortcut.is_active ? 'opacity-70' : ''
                ]">
                    <div class="flex items-start justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="drag-handle cursor-grab text-gray-300 hover:text-gray-400">
                                <ArrowsUpDownIcon class="w-4 h-4" />
                            </span>
                            <span v-if="shortcut.icon" class="text-xl" :style="getIconStyle(shortcut)">{{ shortcut.icon }}</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <button
                                @click="toggleDashboard(shortcut)"
                                class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700"
                                :disabled="dashboardToggling === shortcut.id"
                                title="Toggle dashboard visibility"
                            >
                                <span :class="['text-[10px] px-1.5 py-0.5 rounded', shortcut.show_on_dashboard ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500']">
                                    {{ shortcut.show_on_dashboard ? 'Dashboard' : 'Hidden' }}
                                </span>
                            </button>
                            <button @click="toggleFavorite(shortcut)" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Toggle favorite">
                                <StarSolidIcon v-if="shortcut.is_favorite" class="w-4 h-4 text-amber-400" />
                                <StarIcon v-else class="w-4 h-4 text-gray-400" />
                            </button>
                            <Link :href="route('shortcuts.edit', shortcut.id)" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Edit shortcut">
                                <PencilIcon class="w-4 h-4 text-gray-400" />
                            </Link>
                            <button @click="destroy(shortcut.id)" class="p-1 rounded hover:bg-red-50 dark:hover:bg-red-900/20" title="Delete shortcut">
                                <TrashIcon class="w-4 h-4 text-red-400" />
                            </button>
                        </div>
                    </div>
                    <a :href="shortcut.url" :target="shortcut.target ?? '_blank'" rel="noopener noreferrer" class="block">
                        <div class="flex items-center gap-2">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white hover:text-indigo-600 transition-colors">{{ shortcut.name }}</p>
                            <span class="text-[10px] px-1.5 py-0.5 rounded bg-gray-100 dark:bg-gray-700 text-gray-500">{{ shortcut.category ?? 'Other' }}</span>
                            <span v-if="!shortcut.is_active" class="text-[10px] px-1.5 py-0.5 rounded bg-red-100 text-red-600">Nonaktif</span>
                        </div>
                        <p v-if="shortcut.description" class="text-xs text-gray-500 mt-0.5 line-clamp-2">{{ shortcut.description }}</p>
                        <p class="text-xs text-indigo-500 mt-1.5 truncate">{{ shortcut.url }}</p>
                    </a>
                </div>
            </template>
        </draggable>
        <p v-if="reordering" class="text-xs text-gray-400 mt-3">Menyimpan urutan shortcut...</p>
    </AppLayout>
</template>
