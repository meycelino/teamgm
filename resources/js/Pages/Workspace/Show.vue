<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import { TrashIcon, UserPlusIcon } from '@heroicons/vue/24/outline';

const props = defineProps<{
    workspace: any;
    members: any[];
    canManage: boolean;
    canDelete: boolean;
}>();

const settingsForm = useForm({
    name: props.workspace.name,
    description: props.workspace.description ?? '',
    visibility: props.workspace.visibility ?? 'private',
});

const inviteForm = useForm({ email: '' });

function saveSettings() {
    settingsForm.patch(route('workspaces.update', props.workspace.id));
}

function invite() {
    inviteForm.post(route('workspace-members.store', props.workspace.id), {
        onSuccess: () => inviteForm.reset('email'),
    });
}

function removeMember(memberId: number) {
    if (!window.confirm('Hapus member dari workspace ini?')) return;

    router.delete(route('workspace-members.destroy', { workspace: props.workspace.id, member: memberId }));
}

function deleteWorkspace() {
    if (!window.confirm('Hapus workspace ini? Semua project di workspace ini akan tidak terlihat.')) return;

    router.delete(route('workspaces.destroy', props.workspace.id));
}

const roleColors: Record<string, string> = {
    owner: 'bg-purple-100 text-purple-700',
    admin: 'bg-blue-100 text-blue-700',
    member: 'bg-gray-100 text-gray-600',
    viewer: 'bg-green-100 text-green-700',
};
</script>

<template>
    <Head :title="`${workspace.name} — Settings`" />
    <AppLayout>
        <div class="max-w-2xl mx-auto space-y-6">
            <div class="flex items-center gap-4 mb-2">
                <button @click="$inertia.visit(route('workspaces.index'))" class="text-gray-400 hover:text-gray-600">←</button>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ workspace.name }}</h1>
            </div>

            <!-- General Settings -->
            <div v-if="canManage" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold text-gray-900 dark:text-white mb-4">General Settings</h2>
                <form @submit.prevent="saveSettings" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Nama Workspace</label>
                        <input v-model="settingsForm.name" type="text" required class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1.5">Deskripsi</label>
                        <textarea v-model="settingsForm.description" rows="2" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white resize-none" />
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" :disabled="settingsForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>

            <div v-if="canDelete" class="bg-white dark:bg-gray-800 rounded-xl border border-red-200 dark:border-red-900/50 p-5">
                <h2 class="font-semibold text-red-700 dark:text-red-400 mb-2">Danger Zone</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Hapus workspace jika sudah tidak digunakan. Aksi ini dibatasi untuk owner.</p>
                <button @click="deleteWorkspace" class="px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg">
                    Hapus Workspace
                </button>
            </div>

            <!-- Members -->
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Members ({{ members.length }})</h2>

                <!-- Invite -->
                <form v-if="canManage" @submit.prevent="invite" class="flex gap-2 mb-4">
                    <input
                        v-model="inviteForm.email"
                        type="email"
                        required
                        placeholder="Email member baru..."
                        class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-sm focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white"
                    />
                    <button type="submit" :disabled="inviteForm.processing" class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                        <UserPlusIcon class="w-4 h-4" /> Undang
                    </button>
                </form>
                <p v-if="inviteForm.errors.email" class="text-xs text-red-500 -mt-2 mb-3">{{ inviteForm.errors.email }}</p>

                <ul class="space-y-2">
                    <li v-for="member in members" :key="member.id" class="flex items-center justify-between py-2">
                        <div class="flex items-center gap-3">
                            <img :src="member.avatar_url" :alt="member.name" class="w-8 h-8 rounded-full" />
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">{{ member.name }}</p>
                                <p class="text-xs text-gray-500">{{ member.email }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2">
                            <span :class="['text-xs px-2 py-0.5 rounded-full font-medium', roleColors[member.pivot?.role ?? 'member'] ?? 'bg-gray-100 text-gray-600']">
                                {{ member.pivot?.role ?? 'member' }}
                            </span>
                            <button
                                v-if="canManage && member.pivot?.role !== 'owner'"
                                @click="removeMember(member.id)"
                                class="p-1 text-gray-400 hover:text-red-500 transition-colors"
                            >
                                <TrashIcon class="w-4 h-4" />
                            </button>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </AppLayout>
</template>
