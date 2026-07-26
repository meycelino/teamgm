<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useTheme } from '@/composables/useTheme';
import {
    Bars3Icon,
    MagnifyingGlassIcon,
    PlusIcon,
    BellIcon,
    SunIcon,
    MoonIcon,
    ChevronDownIcon,
    ArrowRightOnRectangleIcon,
    UserCircleIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    user: any;
    workspace?: any;
}>();

const emit = defineEmits<{
    toggleSidebar: [];
    toggleMobileSidebar: [];
}>();

const page = usePage();
const unreadCount = computed(() => (page.props.unreadNotificationsCount as number) ?? 0);
const { isDark, toggleTheme } = useTheme();

const showUserMenu = ref(false);
const showQuickAdd = ref(false);
const searchQuery = ref('');
const quickAddRef = ref<HTMLElement | null>(null);
const userMenuRef = ref<HTMLElement | null>(null);

const logout = () => {
    router.post(route('logout'));
};

const search = () => {
    if (searchQuery.value.trim()) {
        router.get(route('search'), { q: searchQuery.value });
    }
};

const handleOutsideClick = (event: MouseEvent) => {
    const target = event.target as Node;

    if (quickAddRef.value && !quickAddRef.value.contains(target)) {
        showQuickAdd.value = false;
    }

    if (userMenuRef.value && !userMenuRef.value.contains(target)) {
        showUserMenu.value = false;
    }
};

onMounted(() => document.addEventListener('click', handleOutsideClick));
onBeforeUnmount(() => document.removeEventListener('click', handleOutsideClick));
</script>

<template>
    <header class="flex items-center gap-4 px-6 h-16 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800 flex-shrink-0">
        <!-- Toggle sidebar -->
        <button
            @click="$emit('toggleSidebar')"
            class="hidden lg:flex p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
        >
            <Bars3Icon class="w-5 h-5" />
        </button>
        <button
            @click="$emit('toggleMobileSidebar')"
            class="flex lg:hidden p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500"
        >
            <Bars3Icon class="w-5 h-5" />
        </button>

        <!-- Global Search -->
        <div class="flex-1 max-w-md">
            <div class="relative">
                <MagnifyingGlassIcon class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search projects, tasks, CRM, shortcuts..."
                    class="w-full pl-9 pr-4 py-2 text-sm bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent text-gray-900 dark:text-white placeholder-gray-400"
                    @keyup.enter="search"
                />
            </div>
        </div>

        <div class="flex items-center gap-2 ml-auto">
            <!-- Quick Add -->
            <div ref="quickAddRef" class="relative">
                <button
                    @click="showQuickAdd = !showQuickAdd"
                    class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg transition-colors"
                >
                    <PlusIcon class="w-4 h-4" />
                    <span class="hidden sm:inline">Add</span>
                </button>
                <div
                    v-if="showQuickAdd"
                    class="absolute right-0 mt-2 w-48 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50"
                >
                    <div class="py-1">
                        <Link :href="route('projects.create')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                            New Project
                        </Link>
                        <Link :href="route('tasks.create')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                            New Task
                        </Link>
                        <Link :href="route('shortcuts.create')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                            New Shortcut
                        </Link>
                        <Link :href="route('documents.create')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                            Add Document
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Notifications -->
            <Link :href="route('notifications.index')" class="relative p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 dark:text-gray-400">
                <BellIcon class="w-5 h-5" />
                <span
                    v-if="unreadCount > 0"
                    class="absolute -top-0.5 -right-0.5 w-4 h-4 bg-red-500 text-white text-xs rounded-full flex items-center justify-center"
                >
                    {{ unreadCount > 9 ? '9+' : unreadCount }}
                </span>
            </Link>

            <button
                type="button"
                class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800 text-gray-500 dark:text-gray-400"
                :title="isDark ? 'Aktifkan light mode' : 'Aktifkan dark mode'"
                @click="toggleTheme"
            >
                <SunIcon v-if="isDark" class="w-5 h-5" />
                <MoonIcon v-else class="w-5 h-5" />
            </button>

            <!-- User Menu -->
            <div ref="userMenuRef" class="relative">
                <button
                    @click="showUserMenu = !showUserMenu"
                    class="flex items-center gap-2 p-1.5 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800"
                >
                    <img
                        :src="user.avatar_url"
                        :alt="user.name"
                        class="w-7 h-7 rounded-full object-cover"
                    />
                    <ChevronDownIcon class="w-4 h-4 text-gray-500 hidden sm:block" />
                </button>
                <div
                    v-if="showUserMenu"
                    class="absolute right-0 mt-2 w-52 bg-white dark:bg-gray-800 rounded-lg shadow-lg border border-gray-200 dark:border-gray-700 z-50"
                >
                    <div class="px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ user.name }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ user.email }}</p>
                    </div>
                    <div class="py-1">
                        <Link :href="route('profile.edit')" class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700">
                            <UserCircleIcon class="w-4 h-4" />
                            Profile
                        </Link>
                        <button
                            @click="logout"
                            class="flex items-center gap-2 w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20"
                        >
                            <ArrowRightOnRectangleIcon class="w-4 h-4" />
                            Logout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </header>
</template>
