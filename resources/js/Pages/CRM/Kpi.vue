<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import {
    ArrowTrendingUpIcon, BanknotesIcon, UserGroupIcon, ChartBarIcon,
    CheckCircleIcon, ClockIcon, PhoneIcon, PresentationChartBarIcon,
} from '@heroicons/vue/24/outline';

const props = defineProps<{
    metrics: Record<string, number>;
    charts: {
        leads_by_month: any[];
        opportunities_by_stage: any[];
        team_performance: any[];
    };
    bu_breakdown: any[];
    businessUnits: any[];
    filters: Record<string, any>;
    period: string;
    startDate: string;
    endDate: string;
}>();

const periodFilter = ref(props.filters.period ?? 'month');
const buFilter = ref(props.filters.business_unit_id ?? '');

function applyFilter() {
    router.get(route('kpi.index'), {
        period: periodFilter.value,
        business_unit_id: buFilter.value || undefined,
    }, { preserveState: true, replace: true });
}

function formatCurrency(v: number): string {
    if (!v) return 'Rp 0';
    if (v >= 1_000_000_000) return `Rp ${(v / 1_000_000_000).toFixed(1)}M`;
    if (v >= 1_000_000) return `Rp ${(v / 1_000_000).toFixed(1)} jt`;
    if (v >= 1_000) return `Rp ${(v / 1_000).toFixed(0)} rb`;
    return `Rp ${v.toFixed(0)}`;
}

function formatDate(d: string): string {
    return new Date(d).toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
}

const maxLeadsMonth = computed(() => Math.max(...props.charts.leads_by_month.map((d: any) => d.total), 1));
const maxStageValue = computed(() => Math.max(...props.charts.opportunities_by_stage.map((s: any) => Number(s.value) || 0), 1));

const totalOppsForRate = computed(() => props.metrics.opportunities_won + props.metrics.opportunities_lost);
</script>

<template>
    <Head title="KPI – CRM" />
    <AppLayout>
        <div class="space-y-6">
            <!-- Header -->
            <div class="flex flex-col gap-4 md:flex-row md:items-end md:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-teal-600">CRM</p>
                    <h1 class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">KPI Dashboard</h1>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Performa CRM: {{ formatDate(startDate) }} – {{ formatDate(endDate) }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex rounded-lg border border-gray-200 overflow-hidden dark:border-gray-700">
                        <button v-for="p in [['week','Minggu'],['month','Bulan'],['quarter','Kuartal'],['year','Tahun']]" :key="p[0]"
                            @click="periodFilter = p[0]; applyFilter()"
                            :class="['px-3 py-1.5 text-xs font-medium transition', periodFilter === p[0] ? 'bg-teal-600 text-white' : 'text-gray-500 hover:bg-gray-50 dark:text-gray-400 dark:hover:bg-gray-700']">
                            {{ p[1] }}
                        </button>
                    </div>
                    <select v-model="buFilter" @change="applyFilter" class="rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800 dark:text-white">
                        <option value="">Semua BU</option>
                        <option v-for="bu in businessUnits" :key="bu.id" :value="bu.id">{{ bu.name }}</option>
                    </select>
                </div>
            </div>

            <!-- Key Metrics -->
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Pipeline Value</p>
                        <BanknotesIcon class="h-5 w-5 text-teal-500" />
                    </div>
                    <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ formatCurrency(metrics.pipeline_value) }}</p>
                    <p class="mt-1 text-xs text-gray-400">{{ metrics.opportunities_open }} open deal</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Won Value</p>
                        <CheckCircleIcon class="h-5 w-5 text-emerald-500" />
                    </div>
                    <p class="mt-3 text-2xl font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(metrics.won_value) }}</p>
                    <p class="mt-1 text-xs text-gray-400">GP: {{ formatCurrency(metrics.won_gross_profit) }}</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Win Rate</p>
                        <ArrowTrendingUpIcon class="h-5 w-5 text-violet-500" />
                    </div>
                    <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ metrics.win_rate }}%</p>
                    <p class="mt-1 text-xs text-gray-400">{{ metrics.opportunities_won }} won / {{ totalOppsForRate }} closed</p>
                </div>
                <div class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium text-gray-500">Lead Conversion</p>
                        <PhoneIcon class="h-5 w-5 text-amber-500" />
                    </div>
                    <p class="mt-3 text-2xl font-bold text-gray-900 dark:text-white">{{ metrics.conversion_rate }}%</p>
                    <p class="mt-1 text-xs text-gray-400">{{ metrics.leads_converted }}/{{ metrics.leads_total }} leads</p>
                </div>
            </div>

            <!-- Secondary metrics -->
            <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">Leads</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ metrics.leads_total }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">Prospects</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ metrics.prospects_total }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">Opp. Open</p>
                    <p class="mt-1 text-xl font-bold text-blue-600 dark:text-blue-400">{{ metrics.opportunities_open }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">Opp. Won</p>
                    <p class="mt-1 text-xl font-bold text-emerald-600 dark:text-emerald-400">{{ metrics.opportunities_won }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">Follow-up Done</p>
                    <p class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ metrics.follow_ups_done }}</p>
                </div>
                <div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    <p class="text-xs text-gray-500">FU Overdue</p>
                    <p class="mt-1 text-xl font-bold text-red-600">{{ metrics.follow_ups_overdue }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                <!-- Leads by Month chart (bar) -->
                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Leads per Bulan (6 bulan terakhir)</h2>
                    <div v-if="charts.leads_by_month.length === 0" class="mt-4 text-sm text-gray-400">Belum ada data.</div>
                    <div v-else class="mt-4 space-y-2">
                        <div v-for="item in charts.leads_by_month" :key="item.month" class="flex items-center gap-3">
                            <span class="w-16 text-right text-xs text-gray-500">{{ item.month }}</span>
                            <div class="flex-1 overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700" style="height:16px">
                                <div class="h-full rounded-full bg-teal-500 transition-all"
                                    :style="{ width: `${(item.total / maxLeadsMonth) * 100}%` }" />
                            </div>
                            <span class="w-8 text-xs font-semibold text-gray-700 dark:text-gray-200">{{ item.total }}</span>
                        </div>
                    </div>
                </section>

                <!-- Opportunities by Stage -->
                <section class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                    <h2 class="font-semibold text-gray-900 dark:text-white">Pipeline by Stage</h2>
                    <div v-if="charts.opportunities_by_stage.length === 0" class="mt-4 text-sm text-gray-400">Belum ada data.</div>
                    <div v-else class="mt-4 space-y-3">
                        <div v-for="item in charts.opportunities_by_stage" :key="item.pipeline_stage_id">
                            <div class="flex items-center justify-between text-xs text-gray-500 mb-1">
                                <span class="flex items-center gap-1.5">
                                    <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: item.pipeline_stage?.color || '#94a3b8' }" />
                                    {{ item.pipeline_stage?.name ?? 'Unassigned' }}
                                </span>
                                <span>{{ item.total }} deal · {{ formatCurrency(Number(item.value)) }}</span>
                            </div>
                            <div class="overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700" style="height:10px">
                                <div class="h-full rounded-full transition-all"
                                    :style="{ width: `${(Number(item.value) / maxStageValue) * 100}%`, backgroundColor: item.pipeline_stage?.color || '#14b8a6' }" />
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Team Performance -->
            <section v-if="charts.team_performance.length" class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="font-semibold text-gray-900 dark:text-white">Performa Tim (Won)</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Nama</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Won Deals</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Total Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="row in charts.team_performance" :key="row.pic_id">
                                <td class="py-3 text-sm font-medium text-gray-900 dark:text-white">{{ row.pic?.name ?? '—' }}</td>
                                <td class="py-3 text-sm text-gray-600 dark:text-gray-300">{{ row.wins }}</td>
                                <td class="py-3 text-sm font-semibold text-teal-700 dark:text-teal-400">{{ formatCurrency(Number(row.value)) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <!-- Business Unit Breakdown -->
            <section v-if="bu_breakdown.length" class="rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
                <h2 class="font-semibold text-gray-900 dark:text-white">Per Business Unit</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead>
                            <tr>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">BU</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Leads</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Open Opp.</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Won</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Pipeline</th>
                                <th class="py-2 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">Won Value</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="bu in bu_breakdown" :key="bu.id">
                                <td class="py-3">
                                    <div class="flex items-center gap-2">
                                        <span class="h-3 w-3 rounded-full" :style="{ backgroundColor: bu.color || '#14b8a6' }" />
                                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ bu.name }}</span>
                                        <span class="text-xs text-gray-400">{{ bu.code }}</span>
                                    </div>
                                </td>
                                <td class="py-3 text-sm text-gray-600 dark:text-gray-300">{{ bu.leads }}</td>
                                <td class="py-3 text-sm text-gray-600 dark:text-gray-300">{{ bu.opportunities }}</td>
                                <td class="py-3 text-sm text-emerald-600 font-semibold">{{ bu.won }}</td>
                                <td class="py-3 text-sm font-semibold text-teal-700 dark:text-teal-400">{{ formatCurrency(bu.pipeline_value) }}</td>
                                <td class="py-3 text-sm font-semibold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(bu.won_value) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
