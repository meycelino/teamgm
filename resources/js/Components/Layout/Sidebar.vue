<script setup lang="ts">
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import {
    HomeIcon,
    ClipboardDocumentListIcon,
    FolderIcon,
    CalendarDaysIcon,
    DocumentTextIcon,
    BookmarkIcon,
    ChatBubbleBottomCenterTextIcon,
    UsersIcon,
    BellIcon,
    Cog6ToothIcon,
    ChevronDoubleLeftIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    open: boolean;
    mobileOpen: boolean;
    workspace?: any;
}>();

const emit = defineEmits<{
    closeMobile: [];
}>();

const page = usePage();

const navItems = computed(() => {
    const items = [
        { name: 'Dashboard', href: route('dashboard'), icon: HomeIcon },
        { name: 'My Tasks', href: route('my-tasks'), icon: ClipboardDocumentListIcon },
        { name: 'Projects', href: route('projects.index'), icon: FolderIcon },
        { name: 'Calendar', href: route('calendar'), icon: CalendarDaysIcon },
        { name: 'Documents', href: route('documents.index'), icon: DocumentTextIcon },
        { name: 'Shortcut Manager', href: route('shortcuts.index'), icon: BookmarkIcon },
        { name: 'Team', href: route('team'), icon: UsersIcon },
        { name: 'Notifications', href: route('notifications.index'), icon: BellIcon },
    ];

    if (page.props.auth?.user?.can_manage_quotes) {
        items.splice(6, 0, { name: 'Quote Manager', href: route('quotes.index'), icon: ChatBubbleBottomCenterTextIcon });
    }

    return items;
});

const isActive = (href: string) => page.url.startsWith(href.replace(window.location.origin, ''));
</script>

<template>
    <!-- Desktop Sidebar -->
    <aside
        :class="[
            'hidden lg:flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 transition-all duration-300 z-10',
            open ? 'w-64' : 'w-16'
        ]"
    >
        <!-- Logo / Workspace -->
        <div class="flex items-center gap-3 px-4 h-16 border-b border-gray-200 dark:border-gray-800">
            <div class="flex-shrink-0 w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center">
                <span class="text-white font-bold text-sm">M</span>
            </div>
            <span v-if="open" class="font-semibold text-gray-900 dark:text-white truncate text-sm">
                {{ workspace?.name ?? 'MWork' }}
            </span>
        </div>

        <!-- Nav -->
        <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto">
            <Link
                v-for="item in navItems"
                :key="item.name"
                :href="item.href"
                :class="[
                    'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors group',
                    isActive(item.href)
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white'
                ]"
            >
                <component :is="item.icon" class="w-5 h-5 flex-shrink-0" />
                <span v-if="open" class="truncate">{{ item.name }}</span>
            </Link>
        </nav>

        <!-- Settings -->
        <div class="px-2 py-4 border-t border-gray-200 dark:border-gray-800">
            <Link
                :href="route('profile.edit')"
                :class="[
                    'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                    'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white'
                ]"
            >
                <Cog6ToothIcon class="w-5 h-5 flex-shrink-0" />
                <span v-if="open">Settings</span>
            </Link>
        </div>
    </aside>

    <!-- Mobile Sidebar -->
    <aside
        :class="[
            'fixed inset-y-0 left-0 z-30 w-64 flex flex-col bg-white dark:bg-gray-900 border-r border-gray-200 dark:border-gray-800 lg:hidden transform transition-transform duration-300',
            mobileOpen ? 'translate-x-0' : '-translate-x-full'
        ]"
    >
        <div class="flex items-center justify-between px-4 h-16 border-b border-gray-200 dark:border-gray-800">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 flex items-center justify-center">
                    <span class="text-white font-bold text-sm">M</span>
                </div>
                <span class="font-semibold text-gray-900 dark:text-white text-sm">{{ workspace?.name ?? 'MWork' }}</span>
            </div>
            <button @click="$emit('closeMobile')" class="p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-800">
                <ChevronDoubleLeftIcon class="w-5 h-5 text-gray-500" />
            </button>
        </div>
        <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto">
            <Link
                v-for="item in navItems"
                :key="item.name"
                :href="item.href"
                @click="$emit('closeMobile')"
                :class="[
                    'flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-colors',
                    isActive(item.href)
                        ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-900/30 dark:text-indigo-400'
                        : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900 dark:text-gray-400 dark:hover:bg-gray-800 dark:hover:text-white'
                ]"
            >
                <component :is="item.icon" class="w-5 h-5 flex-shrink-0" />
                <span>{{ item.name }}</span>
            </Link>
        </nav>
    </aside>
</template>
