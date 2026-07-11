<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import { ChevronLeftIcon, ChevronRightIcon, PlusIcon, TrashIcon, XMarkIcon } from '@heroicons/vue/24/outline';
import {
    startOfMonth, endOfMonth, eachDayOfInterval, isSameDay, isSameMonth,
    addMonths, subMonths, format, parseISO, startOfWeek, endOfWeek,
} from 'date-fns';

const props = defineProps<{
    tasks: any[];
    events: any[];
    projects: any[];
    year: number;
    month: number;
}>();

const currentDate = ref(new Date(props.year, props.month - 1, 1));
const showEventModal = ref(false);
const editingEvent = ref<any | null>(null);

const eventForm = useForm({
    title: '',
    description: '',
    location: '',
    type: 'meeting',
    project_id: null as number | null,
    start_at: '',
    end_at: '',
    is_all_day: false,
    color: '#6366f1',
});

const days = computed(() => {
    const start = startOfWeek(startOfMonth(currentDate.value), { weekStartsOn: 1 });
    const end = endOfWeek(endOfMonth(currentDate.value), { weekStartsOn: 1 });
    return eachDayOfInterval({ start, end });
});

function tasksOnDay(day: Date) {
    return props.tasks.filter((task) => task.due_date && isSameDay(parseISO(task.due_date), day));
}

function eventsOnDay(day: Date) {
    return props.events.filter((event) => event.start_at && isSameDay(parseISO(event.start_at), day));
}

function navigate(dir: 1 | -1) {
    const next = dir === 1 ? addMonths(currentDate.value, 1) : subMonths(currentDate.value, 1);
    currentDate.value = next;
    router.get(route('calendar'), { year: format(next, 'yyyy'), month: format(next, 'M') }, { preserveState: true, replace: true });
}

function datetimeValue(date: Date) {
    return format(date, "yyyy-MM-dd'T'HH:mm");
}

function parseToInput(value?: string | null) {
    if (!value) return '';
    return format(parseISO(value), "yyyy-MM-dd'T'HH:mm");
}

function openCreate(day = new Date()) {
    const start = new Date(day);
    start.setHours(9, 0, 0, 0);

    const end = new Date(day);
    end.setHours(10, 0, 0, 0);

    editingEvent.value = null;
    eventForm.clearErrors();
    eventForm.title = '';
    eventForm.description = '';
    eventForm.location = '';
    eventForm.type = 'meeting';
    eventForm.project_id = null;
    eventForm.start_at = datetimeValue(start);
    eventForm.end_at = datetimeValue(end);
    eventForm.is_all_day = false;
    eventForm.color = '#6366f1';
    showEventModal.value = true;
}

function openEdit(event: any) {
    editingEvent.value = event;
    eventForm.clearErrors();
    eventForm.title = event.title ?? '';
    eventForm.description = event.description ?? '';
    eventForm.location = event.location ?? '';
    eventForm.type = event.type ?? 'agenda';
    eventForm.project_id = event.project_id ?? null;
    eventForm.start_at = parseToInput(event.start_at);
    eventForm.end_at = parseToInput(event.end_at);
    eventForm.is_all_day = Boolean(event.is_all_day);
    eventForm.color = event.color ?? '#6366f1';
    showEventModal.value = true;
}

function closeModal() {
    showEventModal.value = false;
    editingEvent.value = null;
}

function submitEvent() {
    eventForm.transform((data) => ({
        ...data,
        end_at: data.end_at || null,
        project_id: data.project_id || null,
        color: data.color || '#6366f1',
    }));

    if (editingEvent.value) {
        eventForm.put(route('calendar-events.update', editingEvent.value.id), {
            preserveScroll: true,
            onSuccess: closeModal,
        });
        return;
    }

    eventForm.post(route('calendar-events.store'), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

function destroyEvent() {
    if (!editingEvent.value) return;
    if (!window.confirm('Hapus agenda ini?')) return;

    router.delete(route('calendar-events.destroy', editingEvent.value.id), {
        preserveScroll: true,
        onSuccess: closeModal,
    });
}

const weekdays = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const priorityColors: Record<string, string> = {
    urgent: 'bg-red-500',
    high: 'bg-orange-400',
    medium: 'bg-blue-400',
    low: 'bg-gray-300',
};

const eventTypes = [
    { value: 'meeting', label: 'Rapat' },
    { value: 'agenda', label: 'Agenda' },
    { value: 'visit', label: 'Kunjungan' },
    { value: 'deadline', label: 'Deadline' },
    { value: 'other', label: 'Lainnya' },
];
</script>

<template>
    <Head title="Calendar" />
    <AppLayout>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                {{ format(currentDate, 'MMMM yyyy') }}
            </h1>
            <div class="flex items-center gap-2">
                <button @click="openCreate(new Date())" class="flex items-center gap-2 px-3 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg">
                    <PlusIcon class="w-4 h-4" />
                    Tambah Agenda
                </button>
                <button @click="navigate(-1)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <ChevronLeftIcon class="w-5 h-5 text-gray-600 dark:text-gray-300" />
                </button>
                <button @click="navigate(1)" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                    <ChevronRightIcon class="w-5 h-5 text-gray-600 dark:text-gray-300" />
                </button>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="grid grid-cols-7 border-b border-gray-200 dark:border-gray-700">
                <div v-for="d in weekdays" :key="d" class="py-2 text-center text-xs font-semibold text-gray-500 dark:text-gray-400 uppercase">
                    {{ d }}
                </div>
            </div>

            <div class="grid grid-cols-7">
                <div
                    v-for="day in days"
                    :key="day.toISOString()"
                    :class="[
                        'min-h-[132px] p-2 border-b border-r border-gray-100 dark:border-gray-700/50 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-900 transition-colors',
                        !isSameMonth(day, currentDate) ? 'bg-gray-50 dark:bg-gray-900' : '',
                    ]"
                    @click="openCreate(day)"
                >
                    <p :class="[
                        'text-xs font-medium w-6 h-6 flex items-center justify-center rounded-full',
                        isSameDay(day, new Date()) ? 'bg-indigo-600 text-white' : (isSameMonth(day, currentDate) ? 'text-gray-900 dark:text-white' : 'text-gray-400'),
                    ]">{{ format(day, 'd') }}</p>
                    <div class="mt-1 space-y-1">
                        <div
                            v-for="event in eventsOnDay(day).slice(0, 3)"
                            :key="`event-${event.id}`"
                            class="rounded px-1.5 py-1 text-xs bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 hover:border-indigo-300"
                            @click.stop="openEdit(event)"
                        >
                            <div class="flex items-center gap-1.5">
                                <span class="w-1.5 h-1.5 rounded-full flex-shrink-0" :style="{ backgroundColor: event.color || '#6366f1' }" />
                                <span class="font-medium text-gray-800 dark:text-gray-100 truncate">{{ event.title }}</span>
                            </div>
                            <p class="text-[11px] text-gray-400 truncate">{{ format(parseISO(event.start_at), 'HH:mm') }} {{ event.location ? `- ${event.location}` : '' }}</p>
                        </div>

                        <div
                            v-for="task in tasksOnDay(day).slice(0, 2)"
                            :key="`task-${task.id}`"
                            class="flex items-center gap-1 group cursor-pointer"
                            @click.stop="$inertia.visit(route('tasks.show', task.id))"
                        >
                            <div :class="['w-1.5 h-1.5 rounded-full flex-shrink-0', priorityColors[task.priority] ?? 'bg-gray-300']" />
                            <p class="text-xs text-gray-700 dark:text-gray-300 truncate group-hover:text-indigo-600 transition-colors">{{ task.title }}</p>
                        </div>

                        <p v-if="eventsOnDay(day).length + tasksOnDay(day).length > 5" class="text-xs text-gray-400">
                            +{{ eventsOnDay(day).length + tasksOnDay(day).length - 5 }} lagi
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showEventModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-xl bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 shadow-xl">
                <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                    <h2 class="font-semibold text-gray-900 dark:text-white">{{ editingEvent ? 'Edit Agenda' : 'Tambah Agenda' }}</h2>
                    <button @click="closeModal" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                        <XMarkIcon class="w-5 h-5 text-gray-500" />
                    </button>
                </div>

                <form @submit.prevent="submitEvent" class="p-5 space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Judul *</label>
                        <input v-model="eventForm.title" type="text" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Contoh: Rapat mingguan" />
                        <p v-if="eventForm.errors.title" class="text-xs text-red-500 mt-1">{{ eventForm.errors.title }}</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Mulai *</label>
                            <input v-model="eventForm.start_at" type="datetime-local" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                            <p v-if="eventForm.errors.start_at" class="text-xs text-red-500 mt-1">{{ eventForm.errors.start_at }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Selesai</label>
                            <input v-model="eventForm.end_at" type="datetime-local" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                            <p v-if="eventForm.errors.end_at" class="text-xs text-red-500 mt-1">{{ eventForm.errors.end_at }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Jenis</label>
                            <select v-model="eventForm.type" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                                <option v-for="type in eventTypes" :key="type.value" :value="type.value">{{ type.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Project</label>
                            <select v-model="eventForm.project_id" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                                <option :value="null">Tidak terkait</option>
                                <option v-for="project in projects" :key="project.id" :value="project.id">{{ project.name }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Warna</label>
                            <input v-model="eventForm.color" type="color" class="w-12 h-10 rounded cursor-pointer border-0 p-0" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Lokasi</label>
                        <input v-model="eventForm.location" type="text" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" placeholder="Ruang meeting / Google Meet / lokasi" />
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Catatan</label>
                        <textarea v-model="eventForm.description" rows="3" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white resize-none" placeholder="Agenda, peserta, atau catatan penting..." />
                    </div>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input v-model="eventForm.is_all_day" type="checkbox" class="rounded text-indigo-600" />
                        <span class="text-sm text-gray-700 dark:text-gray-300">Sepanjang hari</span>
                    </label>

                    <div class="flex items-center justify-between gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <button v-if="editingEvent" type="button" @click="destroyEvent" class="flex items-center gap-1.5 px-3 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg">
                            <TrashIcon class="w-4 h-4" />
                            Hapus
                        </button>
                        <span v-else />
                        <div class="flex items-center gap-3">
                            <button type="button" @click="closeModal" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</button>
                            <button type="submit" :disabled="eventForm.processing" class="px-5 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                                {{ eventForm.processing ? 'Menyimpan...' : (editingEvent ? 'Simpan' : 'Tambah') }}
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
