<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import {
    BuildingOfficeIcon,
    BanknotesIcon,
    UserGroupIcon,
    PhoneIcon,
    PresentationChartBarIcon,
    FolderOpenIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    section: string;
    counts: Record<string, number>;
    businessUnits: any[];
    leadWithoutPic: number;
    opportunityWithoutAction: number;
    followUpsToday: number;
    overdueFollowUps: number;
    isWorkspaceAdmin?: boolean;
}>();

const sections = [
    { key: 'overview', label: 'Overview', href: route('crm.index') },
    { key: 'customers', label: 'Customers', href: route('customers.index') },
    { key: 'leads', label: 'Leads', href: route('leads.index') },
    { key: 'prospects', label: 'Prospects', href: route('prospects.index') },
    { key: 'opportunities', label: 'Opportunities', href: route('opportunities.index') },
    { key: 'follow-ups', label: 'Follow-ups', href: route('follow-ups.index') },
    { key: 'content', label: 'Content', href: route('content.index') },
    { key: 'campaigns', label: 'Campaigns', href: route('campaigns.index') },
    { key: 'kpi', label: 'KPI', href: route('kpi.index') },
    { key: 'reports', label: 'Reports', href: route('reports.index') },
];

const cards = [
    { label: 'Business Units', key: 'business_units', icon: BuildingOfficeIcon, color: 'text-teal-600' },
    { label: 'Companies', key: 'companies', icon: FolderOpenIcon, color: 'text-sky-600' },
    { label: 'Contacts', key: 'contacts', icon: UserGroupIcon, color: 'text-indigo-600' },
    { label: 'Leads', key: 'leads', icon: PhoneIcon, color: 'text-amber-600' },
    { label: 'Prospects', key: 'prospects', icon: PresentationChartBarIcon, color: 'text-violet-600' },
    { label: 'Opportunities', key: 'opportunities', icon: BanknotesIcon, color: 'text-emerald-600' },
];
</script>

<template>
    <Head title="CRM" />
    <AppLayout>
        <div class="space-y-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">Business CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">CRM Overview</h1>
                    <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
                        Fondasi modul CRM untuk Gunung Media dan GMComp. Data customer, lead, prospect, pipeline, dan follow-up akan bertumpu di sini, bukan di card task.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link :href="route('business-units.index')" class="rounded-lg bg-teal-600 px-4 py-2 text-sm font-medium text-white hover:bg-teal-700">
                        Manage Business Units
                    </Link>
                    <Link :href="route('leads.index')" class="rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:border-teal-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
                        View Leads
                    </Link>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <component
                    :is="Link"
                    v-for="item in sections"
                    :key="item.key"
                    :href="item.href"
                    :class="[
                        'rounded-full px-3 py-1.5 text-xs font-medium transition-colors',
                        section === item.key
                            ? 'bg-teal-600 text-white'
                            : 'bg-white text-gray-600 ring-1 ring-gray-200 hover:ring-teal-300 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700'
                    ]"
                >
                    {{ item.label }}
                </component>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <div v-for="card in cards" :key="card.key" class="rounded-2xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ card.label }}</p>
                        <component :is="card.icon" class="h-5 w-5" :class="card.color" />
                    </div>
                    <p class="mt-3 text-3xl font-bold text-gray-900 dark:text-white">{{ counts[card.key] ?? 0 }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 lg:col-span-2">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-900 dark:text-white">CRM Health</h2>
                        <span class="text-xs text-gray-400">Workspace scoped</span>
                    </div>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <p class="text-xs text-gray-400">Lead tanpa PIC</p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ leadWithoutPic }}</p>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <p class="text-xs text-gray-400">Opportunity tanpa next action</p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ opportunityWithoutAction }}</p>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <p class="text-xs text-gray-400">Follow-up hari ini</p>
                            <p class="mt-2 text-2xl font-bold text-gray-900 dark:text-white">{{ followUpsToday }}</p>
                        </div>
                        <div class="rounded-xl bg-gray-50 p-4 dark:bg-gray-900/50">
                            <p class="text-xs text-gray-400">Follow-up overdue</p>
                            <p class="mt-2 text-2xl font-bold text-red-600">{{ overdueFollowUps }}</p>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <h2 class="font-semibold text-gray-900 dark:text-white">Business Units</h2>
                        <Link :href="route('business-units.index')" class="text-xs text-teal-600 hover:text-teal-700">Manage</Link>
                    </div>
                    <div v-if="businessUnits.length === 0" class="mt-4 rounded-xl border border-dashed border-gray-200 p-4 text-sm text-gray-400 dark:border-gray-700">
                        Belum ada business unit.
                    </div>
                    <div v-else class="mt-4 space-y-3">
                        <div v-for="unit in businessUnits" :key="unit.id" class="rounded-xl border border-gray-100 px-3 py-3 dark:border-gray-700">
                            <div class="flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ unit.name }}</p>
                                    <p class="text-xs text-gray-400">{{ unit.code || 'No code' }}</p>
                                </div>
                                <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: unit.color || '#14b8a6' }" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </AppLayout>
</template>
