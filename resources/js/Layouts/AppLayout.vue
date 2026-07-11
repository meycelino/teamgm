<script setup lang="ts">
import { ref, computed } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import Sidebar from '@/Components/Layout/Sidebar.vue';
import Topbar from '@/Components/Layout/Topbar.vue';

const page = usePage();
const sidebarOpen = ref(true);
const mobileSidebarOpen = ref(false);

const user = computed(() => page.props.auth.user);
const currentWorkspace = computed(() => page.props.currentWorkspace);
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
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
