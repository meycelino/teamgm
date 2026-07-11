<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import { PencilIcon, TrashIcon, UserPlusIcon, UsersIcon, XMarkIcon } from '@heroicons/vue/24/outline';
import { format, parseISO } from 'date-fns';

const props = defineProps<{
    members: any[];
    workspace: any | null;
    canManage: boolean;
    canManageSystemRoles: boolean;
    currentUserWorkspaceRole?: string | null;
}>();

const editingId = ref<number | null>(null);

const createForm = useForm({
    name: '',
    email: '',
    password: '',
    role: 'member',
    system_role: 'user',
});

const editForm = useForm({
    name: '',
    email: '',
    password: '',
    role: 'member',
    system_role: 'user',
});

const roleColors: Record<string, string> = {
    owner: 'bg-purple-100 text-purple-700',
    admin: 'bg-blue-100 text-blue-700',
    member: 'bg-gray-100 text-gray-600',
    viewer: 'bg-green-100 text-green-700',
};

const systemRoleColors: Record<string, string> = {
    'super-admin': 'bg-amber-100 text-amber-700',
    user: 'bg-slate-100 text-slate-600',
};

function createUser() {
    createForm.post(route('users.store'), {
        preserveScroll: true,
        onSuccess: () => createForm.reset(),
    });
}

function startEdit(member: any) {
    editingId.value = member.id;
    editForm.clearErrors();
    editForm.name = member.name ?? '';
    editForm.email = member.email ?? '';
    editForm.password = '';
    editForm.role = member.pivot?.role ?? 'member';
    editForm.system_role = member.is_super_admin ? 'super-admin' : 'user';
}

function cancelEdit() {
    editingId.value = null;
    editForm.reset();
}

function updateUser(member: any) {
    editForm.put(route('users.update', member.id), {
        preserveScroll: true,
        onSuccess: cancelEdit,
    });
}

function deleteUser(member: any) {
    if (!window.confirm(`Hapus ${member.name} dari workspace ini?`)) return;

    router.delete(route('users.destroy', member.id), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Team" />
    <AppLayout>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Pengguna & Team</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">
                    {{ workspace?.name ?? 'Workspace' }} · {{ members.length }} anggota
                </p>
                <p class="text-xs text-gray-400 mt-1">
                    Role Anda: {{ currentUserWorkspaceRole ?? 'guest' }}
                </p>
            </div>
        </div>

        <div v-if="canManage" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 mb-6">
            <h2 class="font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <UserPlusIcon class="w-5 h-5 text-indigo-500" />
                Tambah Pengguna
            </h2>

            <form @submit.prevent="createUser" class="grid grid-cols-1 lg:grid-cols-6 gap-3">
                <div>
                    <input v-model="createForm.name" type="text" required placeholder="Nama pengguna" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                    <p v-if="createForm.errors.name" class="text-xs text-red-500 mt-1">{{ createForm.errors.name }}</p>
                </div>
                <div>
                    <input v-model="createForm.email" type="email" required placeholder="Email" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                    <p v-if="createForm.errors.email" class="text-xs text-red-500 mt-1">{{ createForm.errors.email }}</p>
                </div>
                <div>
                    <input v-model="createForm.password" type="password" required placeholder="Password awal" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                    <p v-if="createForm.errors.password" class="text-xs text-red-500 mt-1">{{ createForm.errors.password }}</p>
                </div>
                <div>
                    <select v-model="createForm.role" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                        <option value="admin">Admin</option>
                        <option value="member">Member</option>
                        <option value="viewer">Viewer</option>
                    </select>
                    <p v-if="createForm.errors.role" class="text-xs text-red-500 mt-1">{{ createForm.errors.role }}</p>
                </div>
                <div v-if="canManageSystemRoles">
                    <select v-model="createForm.system_role" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                        <option value="user">User Biasa</option>
                        <option value="super-admin">Super Admin</option>
                    </select>
                    <p v-if="createForm.errors.system_role" class="text-xs text-red-500 mt-1">{{ createForm.errors.system_role }}</p>
                </div>
                <button type="submit" :disabled="createForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                    {{ createForm.processing ? 'Menyimpan...' : 'Tambah' }}
                </button>
            </form>
        </div>

        <div v-if="members.length === 0" class="flex flex-col items-center justify-center py-20 text-gray-400">
            <UsersIcon class="w-16 h-16 mb-4" />
            <p class="text-lg font-medium text-gray-500">Belum ada anggota</p>
        </div>

        <div v-else class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <div v-for="member in members" :key="member.id" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                <div v-if="editingId !== member.id" class="flex items-start gap-4">
                    <img :src="member.avatar_url" :alt="member.name" class="w-12 h-12 rounded-full object-cover" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="font-semibold text-gray-900 dark:text-white text-sm">{{ member.name }}</h3>
                            <span :class="['text-xs px-2.5 py-0.5 rounded-full font-medium', roleColors[member.pivot?.role ?? 'member'] ?? 'bg-gray-100 text-gray-600']">
                                {{ member.pivot?.role ?? 'member' }}
                            </span>
                            <span :class="['text-xs px-2.5 py-0.5 rounded-full font-medium', systemRoleColors[member.is_super_admin ? 'super-admin' : 'user']]">
                                {{ member.is_super_admin ? 'super-admin' : 'user' }}
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 mt-0.5 truncate">{{ member.email }}</p>
                        <p v-if="member.pivot?.joined_at" class="text-xs text-gray-400 mt-2">
                            Bergabung {{ format(parseISO(member.pivot.joined_at), 'dd MMM yyyy') }}
                        </p>
                    </div>
                    <div v-if="canManage" class="flex items-center gap-1">
                        <button @click="startEdit(member)" class="p-1.5 rounded hover:bg-gray-100 dark:hover:bg-gray-700" title="Edit pengguna">
                            <PencilIcon class="w-4 h-4 text-gray-500" />
                        </button>
                        <button
                            v-if="member.pivot?.role !== 'owner'"
                            @click="deleteUser(member)"
                            class="p-1.5 rounded hover:bg-red-50 dark:hover:bg-red-900/20"
                            title="Hapus pengguna"
                        >
                            <TrashIcon class="w-4 h-4 text-red-500" />
                        </button>
                    </div>
                </div>

                <form v-else @submit.prevent="updateUser(member)" class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-900 dark:text-white text-sm">Edit Pengguna</h3>
                        <button type="button" @click="cancelEdit" class="p-1 rounded hover:bg-gray-100 dark:hover:bg-gray-700">
                            <XMarkIcon class="w-4 h-4 text-gray-500" />
                        </button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Nama</label>
                            <input v-model="editForm.name" type="text" required class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                            <p v-if="editForm.errors.name" class="text-xs text-red-500 mt-1">{{ editForm.errors.name }}</p>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Email</label>
                            <input v-model="editForm.email" type="email" required class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                            <p v-if="editForm.errors.email" class="text-xs text-red-500 mt-1">{{ editForm.errors.email }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Password baru</label>
                            <input v-model="editForm.password" type="password" placeholder="Kosongkan jika tidak diganti" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white" />
                            <p v-if="editForm.errors.password" class="text-xs text-red-500 mt-1">{{ editForm.errors.password }}</p>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500 mb-1">Role</label>
                            <select v-model="editForm.role" :disabled="member.pivot?.role === 'owner'" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white disabled:opacity-60">
                                <option v-if="member.pivot?.role === 'owner'" value="owner">Owner</option>
                                <option value="admin">Admin</option>
                                <option value="member">Member</option>
                                <option value="viewer">Viewer</option>
                            </select>
                            <p v-if="editForm.errors.role" class="text-xs text-red-500 mt-1">{{ editForm.errors.role }}</p>
                        </div>
                    </div>
                    <div v-if="canManageSystemRoles">
                        <label class="block text-xs text-gray-500 mb-1">Role sistem</label>
                        <select v-model="editForm.system_role" class="w-full px-3 py-2 text-sm border border-gray-300 dark:border-gray-600 rounded-lg focus:ring-2 focus:ring-indigo-500 dark:bg-gray-700 dark:text-white">
                            <option value="user">User Biasa</option>
                            <option value="super-admin">Super Admin</option>
                        </select>
                        <p v-if="editForm.errors.system_role" class="text-xs text-red-500 mt-1">{{ editForm.errors.system_role }}</p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="cancelEdit" class="px-3 py-2 text-sm text-gray-600 hover:text-gray-800">Batal</button>
                        <button type="submit" :disabled="editForm.processing" class="px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                            {{ editForm.processing ? 'Menyimpan...' : 'Simpan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AppLayout>
</template>
