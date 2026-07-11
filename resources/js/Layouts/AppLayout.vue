<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import Sidebar from '@/Components/Layout/Sidebar.vue';
import Topbar from '@/Components/Layout/Topbar.vue';

const page = usePage();
const sidebarOpen = ref(true);
const mobileSidebarOpen = ref(false);

const user = computed(() => page.props.auth.user);
const currentWorkspace = computed(() => page.props.currentWorkspace);
const flash = computed(() => page.props.flash as {
    success?: string | null;
    error?: string | null;
    undo?: {
        type?: string;
        label?: string;
        action_label?: string;
        shortcut?: string;
        url?: string;
        expires_at?: string;
    } | null;
});

const bannerVisible = ref(false);

watch(
    flash,
    (value) => {
        bannerVisible.value = Boolean(value?.success || value?.error || value?.undo);
    },
    { immediate: true, deep: true },
);

function runUndo() {
    if (!flash.value?.undo?.url) {
        return;
    }

    router.post(flash.value.undo.url, {}, {
        preserveScroll: true,
        onSuccess: () => {
            bannerVisible.value = false;
        },
    });
}

function onKeydown(event: KeyboardEvent) {
    const isUndoShortcut = (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'z';

    if (!isUndoShortcut || !bannerVisible.value || !flash.value?.undo?.url) {
        return;
    }

    const target = event.target as HTMLElement | null;
    const tagName = target?.tagName?.toLowerCase();

    if (target?.isContentEditable || ['input', 'textarea', 'select'].includes(tagName ?? '')) {
        return;
    }

    event.preventDefault();
    runUndo();
}

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
});
</script>

<template>
    <div class="flex h-screen bg-gray-50 dark:bg-gray-950 overflow-hidden">
        <!-- Mobile overlay -->
        <div
            v-if="mobileSidebarOpen"
            class="fixed inset-0 z-20 bg-black/50 lg:hidden"
            @click="mobileSidebarOpen = false"
        />

        <!-- Sidebar -->
        <Sidebar
            :open="sidebarOpen"
            :mobile-open="mobileSidebarOpen"
            :workspace="currentWorkspace"
            @close-mobile="mobileSidebarOpen = false"
        />

        <!-- Main content -->
        <div class="flex flex-col flex-1 min-w-0 overflow-hidden">
            <!-- Topbar -->
            <Topbar
                :user="user"
                :workspace="currentWorkspace"
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
                @toggle-mobile-sidebar="mobileSidebarOpen = !mobileSidebarOpen"
            />

            <!-- Page content -->
            <main class="flex-1 overflow-y-auto">
                <div class="p-6">
                    <div
                        v-if="bannerVisible && (flash.success || flash.error || flash.undo)"
                        class="mb-4 rounded-xl border px-4 py-3"
                        :class="flash.error ? 'border-red-200 bg-red-50 text-red-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'"
                    >
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ flash.error ?? flash.undo?.label ?? flash.success }}
                                </p>
                                <p v-if="flash.undo?.url" class="text-xs opacity-80 mt-1">
                                    Tekan {{ flash.undo.shortcut ?? 'Ctrl+Z' }} atau klik undo untuk mengembalikan project.
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                <button
                                    v-if="flash.undo?.url"
                                    type="button"
                                    class="rounded-lg bg-white/80 px-3 py-1.5 text-sm font-medium text-gray-700 hover:bg-white"
                                    @click="runUndo"
                                >
                                    {{ flash.undo.action_label ?? 'Undo' }}
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg px-2 py-1 text-sm text-gray-500 hover:bg-white/70 hover:text-gray-700"
                                    @click="bannerVisible = false"
                                >
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
