<script setup lang="ts">
import AppLayout from '@/Layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import type { AxiosProgressEvent } from 'axios';
import { computed, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import draggable from 'vuedraggable';
import {
    ArrowsUpDownIcon,
    CalendarDaysIcon,
    ChatBubbleLeftRightIcon,
    CheckCircleIcon,
    DocumentTextIcon,
    PencilSquareIcon,
    PaperClipIcon,
    PlusIcon,
    TrashIcon,
} from '@heroicons/vue/24/outline';
import { format, isPast, isToday, parseISO } from 'date-fns';

const props = defineProps<{
    task: any;
    members: any[];
    canUpdateTask?: boolean;
    canUploadAttachments?: boolean;
    canDeleteAttachments?: boolean;
    canReorderAttachments?: boolean;
    canManageAllComments?: boolean;
}>();

const localTask = ref(JSON.parse(JSON.stringify(props.task)));
const newComment = ref('');
const newChecklistTitle = ref('');
const checklistItemInputs = ref<Record<number, string>>({});
const editingCommentId = ref<number | null>(null);
const editingCommentContent = ref('');
const reactionProcessing = ref<Record<string, boolean>>({});
const reactionOptions = ['👍', '❤️', '🎉', '👀', '✅', '🚀'];
const descriptionExpanded = ref(false);
const descriptionEditing = ref(false);
const descriptionSaving = ref(false);
const descriptionDraft = ref('');
const descriptionContentRef = ref<HTMLElement | null>(null);
const descriptionClampRef = ref<HTMLElement | null>(null);
const descriptionOverflowing = ref(false);
const descriptionEditorRef = ref<HTMLTextAreaElement | null>(null);
const commentEditorRefs = ref<Record<number, HTMLTextAreaElement | null>>({});
const newCommentEditorRef = ref<HTMLTextAreaElement | null>(null);
const editingChecklistId = ref<number | null>(null);
const editingChecklistTitle = ref('');
const editingChecklistItemId = ref<number | null>(null);
const editingChecklistItemContent = ref('');
const checklistItemEditorRefs = ref<Record<number, HTMLTextAreaElement | null>>({});
const attachmentInputRef = ref<HTMLInputElement | null>(null);
const attachmentUploading = ref(false);
const attachmentDeletingId = ref<number | null>(null);
const attachmentError = ref('');
const attachmentDragOver = ref(false);
const attachmentReordering = ref(false);
const pendingUploads = ref<Array<{ id: string; name: string; file: File; progress: number; status: 'uploading' | 'done' | 'error'; error: string | null }>>([]);
const previewAttachmentModal = ref<any | null>(null);
const toast = ref<{ type: 'success' | 'error'; message: string } | null>(null);
const toastTimeout = ref<number | null>(null);
let descriptionResizeObserver: ResizeObserver | null = null;
let previewKeyHandler: ((event: KeyboardEvent) => void) | null = null;
const DESCRIPTION_DRAFT_KEY = `task-description-draft:${props.task.id}`;
const ATTACHMENT_ACCEPT = '.jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xls,.xlsx,.csv,.ppt,.pptx,.txt,.zip,.rar';

const page = usePage();
const currentUser = computed(() => page.props.auth?.user ?? null);

const priorityClasses: Record<string, string> = {
    urgent: 'bg-red-100 text-red-700',
    high: 'bg-orange-100 text-orange-700',
    medium: 'bg-blue-100 text-blue-700',
    low: 'bg-gray-100 text-gray-600',
};

const statusClasses: Record<string, string> = {
    backlog: 'bg-gray-100 text-gray-600',
    todo: 'bg-blue-100 text-blue-700',
    in_progress: 'bg-amber-100 text-amber-700',
    review: 'bg-purple-100 text-purple-700',
    done: 'bg-emerald-100 text-emerald-700',
    cancelled: 'bg-red-100 text-red-700',
};

const checklistProgress = computed(() => {
    const items = localTask.value.checklists?.flatMap((checklist: any) => checklist.items ?? []) ?? [];
    if (items.length === 0) return 0;
    return Math.round((items.filter((item: any) => item.is_completed).length / items.length) * 100);
});

function formatDate(value?: string | null) {
    if (!value) return '-';
    return format(parseISO(value), 'dd MMM yyyy');
}

function dueLabel(task: any) {
    if (!task.due_date || task.status === 'done') return null;
    const date = parseISO(task.due_date);
    if (isToday(date)) return { label: 'Jatuh tempo hari ini', class: 'bg-amber-100 text-amber-700' };
    if (isPast(date)) return { label: 'Terlambat', class: 'bg-red-100 text-red-700' };
    return { label: formatDate(task.due_date), class: 'bg-gray-100 text-gray-600' };
}

function measureDescriptionOverflow() {
    if (!descriptionContentRef.value || !descriptionClampRef.value || descriptionExpanded.value || descriptionEditing.value) {
        descriptionOverflowing.value = false;
        return;
    }

    descriptionOverflowing.value = descriptionContentRef.value.scrollHeight > descriptionClampRef.value.clientHeight + 1;
}

function startDescriptionEdit() {
    descriptionDraft.value = window.localStorage.getItem(DESCRIPTION_DRAFT_KEY) ?? localTask.value.description ?? '';
    descriptionEditing.value = true;
    descriptionExpanded.value = true;

    nextTick(() => {
        autosizeTextarea(descriptionEditorRef.value);
        descriptionEditorRef.value?.focus();
        descriptionEditorRef.value?.setSelectionRange(descriptionEditorRef.value.value.length, descriptionEditorRef.value.value.length);
    });
}

function cancelDescriptionEdit() {
    descriptionEditing.value = false;

    nextTick(() => {
        measureDescriptionOverflow();
    });
}

function showToast(message: string, type: 'success' | 'error' = 'success') {
    toast.value = { message, type };

    if (toastTimeout.value) {
        window.clearTimeout(toastTimeout.value);
    }

    toastTimeout.value = window.setTimeout(() => {
        toast.value = null;
        toastTimeout.value = null;
    }, 2200);
}

async function saveDescription() {
    descriptionSaving.value = true;

    try {
        const response = await window.axios.patch(route('tasks.update', localTask.value.id), {
            description: descriptionDraft.value.trim() || null,
        });

        localTask.value = {
            ...localTask.value,
            ...response.data,
        };
        window.localStorage.removeItem(DESCRIPTION_DRAFT_KEY);
        descriptionEditing.value = false;
        showToast('Deskripsi berhasil diperbarui.');

        nextTick(() => {
            measureDescriptionOverflow();
        });
    } finally {
        descriptionSaving.value = false;
    }
}

function autosizeTextarea(textarea: HTMLTextAreaElement | null) {
    if (!textarea) {
        return;
    }

    textarea.style.height = 'auto';
    textarea.style.height = `${textarea.scrollHeight}px`;
}

function updateTask(payload: Record<string, any>) {
    router.patch(route('tasks.update', localTask.value.id), payload, {
        preserveScroll: true,
        onSuccess: () => router.reload(),
    });
}

function updateFromSelect(event: Event, field: 'status' | 'priority') {
    updateTask({ [field]: (event.target as HTMLSelectElement).value });
}

function updateAssignee(event: Event) {
    const value = (event.target as HTMLSelectElement).value;
    updateTask({ assigned_to: value ? Number(value) : null });
}

function openAttachmentPicker() {
    if (!props.canUploadAttachments || attachmentUploading.value) {
        return;
    }

    attachmentInputRef.value?.click();
}

function normalizeAttachmentFiles(files: FileList | File[]) {
    return Array.from(files ?? []);
}

function makeUploadId(file: File) {
    return `${file.name}-${file.size}-${file.lastModified}-${Math.random().toString(36).slice(2, 8)}`;
}

function fileExtension(name: string) {
    return name.split('.').pop()?.toLowerCase() ?? '';
}

function previewLabel(attachment: any) {
    if (attachment.is_image) return 'Preview gambar';
    if (attachment.is_pdf) return 'Preview PDF';
    return `File ${String(attachment.extension || fileExtension(attachment.original_name || '')).toUpperCase() || 'lampiran'}`;
}

function previewBadgeLabel(attachment: any) {
    if (attachment.is_pdf) return 'PDF';

    const extension = String(attachment.extension || fileExtension(attachment.original_name || '')).toUpperCase();
    return extension || 'FILE';
}

async function uploadAttachments(files: File[]) {
    attachmentError.value = '';

    if (!files.length) {
        return;
    }

    attachmentUploading.value = true;

    try {
        const uploadTasks = files.map((file) => uploadSingleAttachment(file));

        await Promise.all(uploadTasks);

        if (pendingUploads.value.some((item) => item.status === 'done')) {
            showToast('Attachment berhasil diunggah.');
        }

        window.setTimeout(() => {
            pendingUploads.value = pendingUploads.value.filter((item) => item.status === 'error');
        }, 1600);
    } catch (error: any) {
        attachmentError.value = error?.response?.data?.errors?.files?.[0]
            ?? error?.response?.data?.errors?.['files.0']?.[0]
            ?? error?.response?.data?.message
            ?? 'Upload attachment gagal.';
        showToast(attachmentError.value, 'error');
    } finally {
        attachmentUploading.value = false;
        attachmentDragOver.value = false;

        if (attachmentInputRef.value) {
            attachmentInputRef.value.value = '';
        }
    }
}

async function uploadSingleAttachment(file: File, existingUploadId?: string) {
    const uploadId = existingUploadId ?? makeUploadId(file);
    let item = pendingUploads.value.find((entry) => entry.id === uploadId);

    if (!item) {
        item = {
            id: uploadId,
            name: file.name,
            file,
            progress: 0,
            status: 'uploading',
            error: null,
        };

        pendingUploads.value.push(item);
    } else {
        item.name = file.name;
        item.file = file;
        item.progress = 0;
        item.status = 'uploading';
        item.error = null;
    }

    const formData = new FormData();
    formData.append('files[]', file);

    try {
        const response = await window.axios.post(route('task-attachments.store', localTask.value.id), formData, {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
            onUploadProgress: (progressEvent: AxiosProgressEvent) => {
                const total = progressEvent.total ?? file.size ?? 0;
                item!.progress = total > 0 ? Math.round((progressEvent.loaded / total) * 100) : 0;
            },
        });

        const uploadedAttachment = response.data.attachments?.[0];
        if (uploadedAttachment) {
            localTask.value.attachments.push(uploadedAttachment);
        }

        item.progress = 100;
        item.status = 'done';
    } catch (error: any) {
        const message = error?.response?.data?.errors?.files?.[0]
            ?? error?.response?.data?.errors?.['files.0']?.[0]
            ?? error?.response?.data?.message
            ?? `Upload file ${file.name} gagal.`;

        item.status = 'error';
        item.error = message;
        attachmentError.value = message;
    }
}

async function onAttachmentSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    await uploadAttachments(normalizeAttachmentFiles(input.files ?? []));
}

function onAttachmentDrop(event: DragEvent) {
    if (!props.canUploadAttachments) {
        return;
    }

    event.preventDefault();
    attachmentDragOver.value = false;
    void uploadAttachments(normalizeAttachmentFiles(event.dataTransfer?.files ?? []));
}

function onAttachmentDragOver(event: DragEvent) {
    if (!props.canUploadAttachments) {
        return;
    }

    event.preventDefault();
    attachmentDragOver.value = true;
}

function onAttachmentDragLeave() {
    attachmentDragOver.value = false;
}

async function reorderAttachments() {
    if (!props.canReorderAttachments) {
        return;
    }

    attachmentReordering.value = true;

    try {
        await window.axios.post(route('task-attachments.reorder', localTask.value.id), {
            ids: localTask.value.attachments.map((attachment: any) => attachment.id),
        });
        showToast('Urutan attachment diperbarui.');
    } catch (error: any) {
        attachmentError.value = error?.response?.data?.message ?? 'Urutan attachment gagal disimpan.';
        showToast(attachmentError.value, 'error');
    } finally {
        attachmentReordering.value = false;
    }
}

async function retryUpload(upload: { id: string; file: File }) {
    attachmentError.value = '';
    attachmentUploading.value = true;

    try {
        await uploadSingleAttachment(upload.file, upload.id);

        if (pendingUploads.value.find((item) => item.id === upload.id)?.status === 'done') {
            showToast('Upload attachment berhasil dicoba ulang.');
        }
    } finally {
        attachmentUploading.value = pendingUploads.value.some((item) => item.status === 'uploading');
        window.setTimeout(() => {
            pendingUploads.value = pendingUploads.value.filter((item) => item.status === 'error');
        }, 1600);
    }
}

function openAttachmentPreview(attachment: any) {
    if (!attachment.previewable) {
        return;
    }

    previewAttachmentModal.value = attachment;
}

function closeAttachmentPreview() {
    previewAttachmentModal.value = null;
}

async function deleteAttachment(attachment: any) {
    if (!props.canDeleteAttachments || !window.confirm(`Hapus attachment "${attachment.original_name}"?`)) {
        return;
    }

    attachmentDeletingId.value = attachment.id;
    attachmentError.value = '';

    try {
        await window.axios.delete(route('task-attachments.destroy', [localTask.value.id, attachment.id]));
        localTask.value.attachments = localTask.value.attachments.filter((item: any) => item.id !== attachment.id);
        showToast('Attachment dihapus.');
    } catch (error: any) {
        attachmentError.value = error?.response?.data?.message ?? 'Attachment gagal dihapus.';
        showToast(attachmentError.value, 'error');
    } finally {
        attachmentDeletingId.value = null;
    }
}

async function addChecklist() {
    if (!newChecklistTitle.value.trim()) return;

    const response = await window.axios.post(route('checklists.store', localTask.value.id), {
        title: newChecklistTitle.value,
    });

    localTask.value.checklists.push(response.data);
    newChecklistTitle.value = '';
    showToast('Checklist berhasil ditambahkan.');
}

async function addChecklistItem(checklist: any) {
    const content = checklistItemInputs.value[checklist.id]?.trim();
    if (!content) return;

    const response = await window.axios.post(route('checklist-items.store', [localTask.value.id, checklist.id]), {
        content,
    });

    checklist.items.push(response.data);
    checklistItemInputs.value[checklist.id] = '';
    showToast('Item checklist berhasil ditambahkan.');
}

async function toggleChecklistItem(checklist: any, item: any) {
    const nextValue = !item.is_completed;
    await window.axios.put(route('checklist-items.update', [localTask.value.id, checklist.id, item.id]), {
        is_completed: nextValue,
    });
    item.is_completed = nextValue;
    showToast(nextValue ? 'Checklist ditandai selesai.' : 'Checklist dikembalikan aktif.');
}

function startChecklistEdit(checklist: any) {
    editingChecklistId.value = checklist.id;
    editingChecklistTitle.value = checklist.title;
}

function cancelChecklistEdit() {
    editingChecklistId.value = null;
    editingChecklistTitle.value = '';
}

async function saveChecklist(checklist: any) {
    const title = editingChecklistTitle.value.trim();
    if (!title) return;

    const response = await window.axios.put(route('checklists.update', [localTask.value.id, checklist.id]), {
        title,
    });

    checklist.title = response.data.title;
    cancelChecklistEdit();
    showToast('Judul checklist diperbarui.');
}

async function deleteChecklist(checklist: any) {
    if (!window.confirm(`Hapus checklist "${checklist.title}"?`)) return;

    await window.axios.delete(route('checklists.destroy', [localTask.value.id, checklist.id]));
    localTask.value.checklists = localTask.value.checklists.filter((item: any) => item.id !== checklist.id);
    showToast('Checklist dihapus.');
}

function startChecklistItemEdit(item: any) {
    editingChecklistItemId.value = item.id;
    editingChecklistItemContent.value = item.content;

    nextTick(() => {
        autosizeTextarea(checklistItemEditorRefs.value[item.id] ?? null);
        checklistItemEditorRefs.value[item.id]?.focus();
    });
}

function cancelChecklistItemEdit() {
    editingChecklistItemId.value = null;
    editingChecklistItemContent.value = '';
}

async function saveChecklistItem(checklist: any, item: any) {
    const content = editingChecklistItemContent.value.trim();
    if (!content) return;

    const response = await window.axios.put(route('checklist-items.update', [localTask.value.id, checklist.id, item.id]), {
        content,
    });

    Object.assign(item, response.data);
    cancelChecklistItemEdit();
    showToast('Item checklist diperbarui.');
}

async function deleteChecklistItem(checklist: any, item: any) {
    if (!window.confirm('Hapus item checklist ini?')) return;

    await window.axios.delete(route('checklist-items.destroy', [localTask.value.id, checklist.id, item.id]));
    checklist.items = checklist.items.filter((entry: any) => entry.id !== item.id);
    showToast('Item checklist dihapus.');
}

async function addComment() {
    if (!newComment.value.trim()) return;

    const response = await window.axios.post(route('task-comments.store', localTask.value.id), {
        content: newComment.value,
    });

    localTask.value.comments.push(response.data);
    newComment.value = '';
    showToast('Komentar berhasil ditambahkan.');
}

function canEditComment(comment: any) {
    return comment.user_id === currentUser.value?.id || props.canManageAllComments;
}

function groupedReactions(comment: any) {
    type ReactionGroup = { emoji: string; count: number; users: string[]; reacted: boolean };
    const groups = new Map<string, ReactionGroup>();

    for (const reaction of comment.reactions ?? []) {
        const current: ReactionGroup = groups.get(reaction.emoji) ?? {
            emoji: reaction.emoji,
            count: 0,
            users: [] as string[],
            reacted: false,
        };

        current.count += 1;
        current.users.push(reaction.user?.name ?? 'User');
        if (reaction.user_id === currentUser.value?.id) {
            current.reacted = true;
        }

        groups.set(reaction.emoji, current);
    }

    return Array.from(groups.values()) as ReactionGroup[];
}

function startEditComment(comment: any) {
    editingCommentId.value = comment.id;
    editingCommentContent.value = comment.content;

    nextTick(() => {
        autosizeTextarea(commentEditorRefs.value[comment.id] ?? null);
        commentEditorRefs.value[comment.id]?.focus();
    });
}

function cancelEditComment() {
    editingCommentId.value = null;
    editingCommentContent.value = '';
}

async function saveComment(comment: any) {
    if (!editingCommentContent.value.trim()) return;

    const response = await window.axios.patch(route('task-comments.update', [localTask.value.id, comment.id]), {
        content: editingCommentContent.value,
    });

    Object.assign(comment, response.data);
    cancelEditComment();
    showToast('Komentar berhasil diperbarui.');
}

async function deleteComment(comment: any) {
    const reason = props.canManageAllComments && comment.user_id !== currentUser.value?.id
        ? window.prompt('Alasan penghapusan (opsional):') ?? ''
        : '';

    const confirmed = window.confirm('Hapus komentar ini?');
    if (!confirmed) return;

    await window.axios.delete(route('task-comments.destroy', [localTask.value.id, comment.id]), {
        data: reason ? { reason } : {},
    });

    localTask.value.comments = localTask.value.comments.filter((item: any) => item.id !== comment.id);
    showToast('Komentar dihapus.');
}

async function toggleReaction(comment: any, emoji: string) {
    const key = `${comment.id}:${emoji}`;
    reactionProcessing.value[key] = true;

    try {
        const response = await window.axios.post(route('task-comment-reactions.toggle', [localTask.value.id, comment.id]), {
            emoji,
        });

        comment.reactions = response.data.reactions;
    } finally {
        reactionProcessing.value[key] = false;
    }
}

function deleteTask() {
    if (!window.confirm('Hapus task ini?')) return;

    router.delete(route('tasks.destroy', localTask.value.id), {
        data: { redirect_to: 'project' },
    });
}

function onDescriptionEditorInput() {
    autosizeTextarea(descriptionEditorRef.value);
}

function onCommentEditorInput(commentId: number) {
    autosizeTextarea(commentEditorRefs.value[commentId] ?? null);
}

function onNewCommentInput() {
    autosizeTextarea(newCommentEditorRef.value);
}

function onDescriptionEditorKeydown(event: KeyboardEvent) {
    if (event.key === 'Escape') {
        event.preventDefault();
        cancelDescriptionEdit();
        return;
    }

    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        void saveDescription();
    }
}

function onCommentEditorKeydown(event: KeyboardEvent, comment: any) {
    if (event.key === 'Escape') {
        event.preventDefault();
        cancelEditComment();
        return;
    }

    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        void saveComment(comment);
    }
}

function onNewCommentKeydown(event: KeyboardEvent) {
    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        void addComment();
    }
}

function onChecklistEditorKeydown(event: KeyboardEvent, checklist: any) {
    if (event.key === 'Escape') {
        event.preventDefault();
        cancelChecklistEdit();
        return;
    }

    if (event.key === 'Enter') {
        event.preventDefault();
        void saveChecklist(checklist);
    }
}

function onChecklistItemEditorInput(itemId: number) {
    autosizeTextarea(checklistItemEditorRefs.value[itemId] ?? null);
}

function onChecklistItemEditorKeydown(event: KeyboardEvent, checklist: any, item: any) {
    if (event.key === 'Escape') {
        event.preventDefault();
        cancelChecklistItemEdit();
        return;
    }

    if ((event.ctrlKey || event.metaKey) && event.key === 'Enter') {
        event.preventDefault();
        void saveChecklistItem(checklist, item);
    }
}

onMounted(() => {
    descriptionDraft.value = localTask.value.description ?? '';

    nextTick(() => {
        measureDescriptionOverflow();
        autosizeTextarea(newCommentEditorRef.value);
    });

    if (typeof ResizeObserver !== 'undefined') {
        descriptionResizeObserver = new ResizeObserver(() => {
            measureDescriptionOverflow();
        });

        if (descriptionContentRef.value) {
            descriptionResizeObserver.observe(descriptionContentRef.value);
        }

        if (descriptionClampRef.value) {
            descriptionResizeObserver.observe(descriptionClampRef.value);
        }
    }

    previewKeyHandler = (event: KeyboardEvent) => {
        if (event.key === 'Escape' && previewAttachmentModal.value) {
            closeAttachmentPreview();
        }
    };

    window.addEventListener('keydown', previewKeyHandler);
});

onBeforeUnmount(() => {
    descriptionResizeObserver?.disconnect();

    if (toastTimeout.value) {
        window.clearTimeout(toastTimeout.value);
    }

    if (previewKeyHandler) {
        window.removeEventListener('keydown', previewKeyHandler);
    }
});

watch(() => localTask.value.description, () => {
    descriptionDraft.value = localTask.value.description ?? '';

    nextTick(() => {
        measureDescriptionOverflow();
    });
});

watch(descriptionExpanded, () => {
    nextTick(() => {
        measureDescriptionOverflow();
    });
});

watch(editingCommentContent, () => {
    if (editingCommentId.value !== null) {
        nextTick(() => {
            autosizeTextarea(commentEditorRefs.value[editingCommentId.value!] ?? null);
        });
    }
});

watch(newComment, () => {
    nextTick(() => {
        autosizeTextarea(newCommentEditorRef.value);
    });
});

watch(descriptionDraft, (value) => {
    if (descriptionEditing.value) {
        window.localStorage.setItem(DESCRIPTION_DRAFT_KEY, value);
    }
});
</script>

<template>
    <Head :title="localTask.title" />
    <AppLayout>
        <div class="max-w-5xl mx-auto">
            <div
                v-if="toast"
                :class="[
                    'mb-4 rounded-lg border px-4 py-3 text-sm shadow-sm',
                    toast.type === 'success' ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700'
                ]"
            >
                {{ toast.message }}
            </div>

            <div class="flex items-start justify-between gap-4 mb-6">
                <div>
                    <Link :href="route('projects.show', localTask.project.id)" class="text-sm text-indigo-600 hover:text-indigo-700">
                        {{ localTask.project.name }}
                    </Link>
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white mt-1">{{ localTask.title }}</h1>
                    <div class="flex items-center gap-2 mt-2 flex-wrap">
                        <span :class="['text-xs px-2 py-0.5 rounded-full capitalize', statusClasses[localTask.status] ?? 'bg-gray-100 text-gray-600']">{{ localTask.status.replace('_', ' ') }}</span>
                        <span :class="['text-xs px-2 py-0.5 rounded-full capitalize', priorityClasses[localTask.priority] ?? 'bg-gray-100 text-gray-600']">{{ localTask.priority }}</span>
                        <span v-if="dueLabel(localTask)" :class="['text-xs px-2 py-0.5 rounded-full', dueLabel(localTask)!.class]">{{ dueLabel(localTask)!.label }}</span>
                    </div>
                </div>
                <div class="shrink-0 flex items-center gap-2">
                    <Link
                        :href="route('tasks.edit', localTask.id)"
                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg hover:border-indigo-300 hover:text-indigo-600"
                    >
                        Edit Task
                    </Link>
                    <button
                        @click="deleteTask"
                        class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-red-600 bg-white dark:bg-gray-800 border border-red-200 dark:border-red-900/50 rounded-lg hover:bg-red-50 dark:hover:bg-red-900/20"
                    >
                        <TrashIcon class="w-4 h-4" />
                        Hapus
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 space-y-6">
                    <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <h2 class="font-semibold text-gray-900 dark:text-white">Deskripsi</h2>
                            <button
                                v-if="canUpdateTask && !descriptionEditing"
                                type="button"
                                class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 hover:text-indigo-700"
                                @click="startDescriptionEdit"
                            >
                                <PencilSquareIcon class="h-4 w-4" />
                                Edit
                            </button>
                        </div>

                        <div v-if="descriptionEditing" class="space-y-3">
                            <textarea
                                id="task-description-editor"
                                ref="descriptionEditorRef"
                                v-model="descriptionDraft"
                                rows="6"
                                class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-700 focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200"
                                placeholder="Tulis deskripsi task..."
                                @input="onDescriptionEditorInput"
                                @keydown="onDescriptionEditorKeydown"
                            />
                            <p class="text-xs text-gray-400">Gunakan `Ctrl+Enter` atau `Cmd+Enter` untuk simpan cepat.</p>
                            <div class="flex items-center justify-end gap-2">
                                <button
                                    type="button"
                                    class="px-3 py-1.5 text-xs text-gray-500 hover:text-gray-700 dark:text-gray-300 dark:hover:text-white"
                                    @click="cancelDescriptionEdit"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 disabled:opacity-60"
                                    :disabled="descriptionSaving"
                                    @click="saveDescription"
                                >
                                    {{ descriptionSaving ? 'Menyimpan...' : 'Simpan' }}
                                </button>
                            </div>
                        </div>

                        <div v-else-if="localTask.description" class="relative">
                            <div
                                ref="descriptionClampRef"
                                :class="[
                                    'overflow-hidden rounded-lg border border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-700 dark:bg-gray-900/50',
                                    !descriptionExpanded ? 'max-h-[7rem]' : ''
                                ]"
                            >
                                <p
                                    ref="descriptionContentRef"
                                    class="text-sm text-gray-700 dark:text-gray-300 whitespace-pre-line break-words [overflow-wrap:anywhere]"
                                >
                                    {{ localTask.description }}
                                </p>
                            </div>

                            <div
                                v-if="descriptionOverflowing && !descriptionExpanded"
                                class="pointer-events-none absolute inset-x-0 bottom-0 h-12 rounded-b-lg bg-gradient-to-t from-white via-white/90 to-transparent dark:from-gray-800 dark:via-gray-800/90"
                            />

                            <div v-if="descriptionOverflowing || descriptionExpanded" class="mt-2">
                                <button
                                    type="button"
                                    class="inline text-sm font-medium text-indigo-600 hover:text-indigo-700"
                                    @click="descriptionExpanded = !descriptionExpanded"
                                >
                                    {{ descriptionExpanded ? 'Show less' : 'Read more' }}
                                </button>
                            </div>
                        </div>
                        <div v-else class="flex items-center justify-between gap-3 rounded-lg border border-dashed border-gray-200 bg-gray-50 px-4 py-4 dark:border-gray-700 dark:bg-gray-900/40">
                            <p class="text-sm text-gray-400">Belum ada deskripsi.</p>
                            <button
                                v-if="canUpdateTask"
                                type="button"
                                class="text-xs font-medium text-indigo-600 hover:text-indigo-700"
                                @click="startDescriptionEdit"
                            >
                                Tambah deskripsi
                            </button>
                        </div>
                    </section>

                    <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                        <div class="flex items-center justify-between mb-4">
                            <h2 class="font-semibold text-gray-900 dark:text-white">Checklist</h2>
                            <span class="text-sm text-gray-500">{{ checklistProgress }}%</span>
                        </div>
                        <div class="h-2 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden mb-4">
                            <div class="h-full bg-emerald-500 rounded-full" :style="{ width: `${checklistProgress}%` }" />
                        </div>

                        <div class="space-y-4">
                            <div v-for="checklist in localTask.checklists" :key="checklist.id" class="border border-gray-100 dark:border-gray-700 rounded-lg p-3">
                                <div class="mb-2 flex items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <input
                                            v-if="editingChecklistId === checklist.id"
                                            v-model="editingChecklistTitle"
                                            type="text"
                                            class="w-full rounded-lg border-gray-300 text-sm font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                            @keydown="onChecklistEditorKeydown($event, checklist)"
                                        />
                                        <button
                                            v-else
                                            type="button"
                                            class="text-left text-sm font-semibold text-gray-900 dark:text-white"
                                            @click="startChecklistEdit(checklist)"
                                        >
                                            {{ checklist.title }}
                                        </button>
                                    </div>

                                    <div class="flex items-center gap-2">
                                        <button
                                            v-if="editingChecklistId === checklist.id"
                                            type="button"
                                            class="text-xs text-indigo-600 hover:text-indigo-700"
                                            @click="saveChecklist(checklist)"
                                        >
                                            Simpan
                                        </button>
                                        <button
                                            v-if="editingChecklistId === checklist.id"
                                            type="button"
                                            class="text-xs text-gray-500 hover:text-gray-700"
                                            @click="cancelChecklistEdit"
                                        >
                                            Batal
                                        </button>
                                        <button
                                            v-else
                                            type="button"
                                            class="text-xs text-gray-500 hover:text-indigo-600"
                                            @click="startChecklistEdit(checklist)"
                                        >
                                            Edit
                                        </button>
                                        <button
                                            type="button"
                                            class="text-xs text-red-600 hover:text-red-700"
                                            @click="deleteChecklist(checklist)"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                                <div class="space-y-2">
                                    <div v-for="item in checklist.items" :key="item.id" class="flex items-start gap-2 text-sm">
                                        <input :checked="item.is_completed" type="checkbox" class="mt-0.5 rounded text-indigo-600" @change="toggleChecklistItem(checklist, item)" />
                                        <div class="min-w-0 flex-1">
                                            <textarea
                                                v-if="editingChecklistItemId === item.id"
                                                :ref="(el) => { checklistItemEditorRefs[item.id] = el as HTMLTextAreaElement | null; }"
                                                v-model="editingChecklistItemContent"
                                                rows="2"
                                                class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white resize-none overflow-hidden"
                                                @input="onChecklistItemEditorInput(item.id)"
                                                @keydown="onChecklistItemEditorKeydown($event, checklist, item)"
                                            />
                                            <button
                                                v-else
                                                type="button"
                                                :class="['w-full text-left break-words', item.is_completed ? 'line-through text-gray-400' : 'text-gray-700 dark:text-gray-300']"
                                                @click="startChecklistItemEdit(item)"
                                            >
                                                {{ item.content }}
                                            </button>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <button
                                                v-if="editingChecklistItemId === item.id"
                                                type="button"
                                                class="text-xs text-indigo-600 hover:text-indigo-700"
                                                @click="saveChecklistItem(checklist, item)"
                                            >
                                                Simpan
                                            </button>
                                            <button
                                                v-if="editingChecklistItemId === item.id"
                                                type="button"
                                                class="text-xs text-gray-500 hover:text-gray-700"
                                                @click="cancelChecklistItemEdit"
                                            >
                                                Batal
                                            </button>
                                            <button
                                                v-else
                                                type="button"
                                                class="text-xs text-gray-500 hover:text-indigo-600"
                                                @click="startChecklistItemEdit(item)"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                class="text-xs text-red-600 hover:text-red-700"
                                                @click="deleteChecklistItem(checklist, item)"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <form @submit.prevent="addChecklistItem(checklist)" class="flex gap-2 mt-3">
                                    <input v-model="checklistItemInputs[checklist.id]" type="text" class="flex-1 text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" placeholder="Tambah item..." />
                                    <button type="submit" class="px-3 py-2 text-sm bg-gray-900 text-white dark:bg-gray-700 rounded-lg">Tambah</button>
                                </form>
                            </div>
                        </div>

                        <form @submit.prevent="addChecklist" class="flex gap-2 mt-4">
                            <input v-model="newChecklistTitle" type="text" class="flex-1 text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white" placeholder="Judul checklist baru..." />
                            <button type="submit" class="flex items-center gap-1.5 px-3 py-2 text-sm bg-indigo-600 text-white rounded-lg">
                                <PlusIcon class="w-4 h-4" />
                                Checklist
                            </button>
                        </form>
                    </section>

                    <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                        <h2 class="font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                            <ChatBubbleLeftRightIcon class="w-5 h-5" />
                            Komentar
                        </h2>
                        <div class="space-y-3 mb-4">
                            <div v-for="comment in localTask.comments" :key="comment.id" class="flex gap-3">
                                <img :src="comment.user?.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(comment.user?.name ?? 'User')}&background=6366f1&color=fff`" :alt="comment.user?.name" class="w-8 h-8 rounded-full" />
                                <div class="flex-1 bg-gray-50 dark:bg-gray-900 rounded-lg p-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <p class="text-sm font-medium text-gray-900 dark:text-white">{{ comment.user?.name ?? 'User' }}</p>
                                        <p class="text-xs text-gray-400">{{ format(parseISO(comment.created_at), 'dd MMM yyyy HH:mm') }}</p>
                                    </div>
                                    <div v-if="editingCommentId === comment.id" class="mt-2 space-y-2">
                                        <textarea
                                            :ref="(el) => { commentEditorRefs[comment.id] = el as HTMLTextAreaElement | null; }"
                                            v-model="editingCommentContent"
                                            rows="3"
                                            class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white resize-none overflow-hidden"
                                            @input="onCommentEditorInput(comment.id)"
                                            @keydown="onCommentEditorKeydown($event, comment)"
                                        />
                                        <p class="text-[11px] text-gray-400">Gunakan `Ctrl+Enter` atau `Cmd+Enter` untuk simpan cepat. `Esc` untuk batal.</p>
                                        <div class="flex items-center justify-end gap-2">
                                            <button type="button" @click="cancelEditComment" class="px-3 py-1.5 text-xs text-gray-500">Batal</button>
                                            <button type="button" @click="saveComment(comment)" class="px-3 py-1.5 text-xs bg-indigo-600 text-white rounded-lg">Simpan</button>
                                        </div>
                                    </div>
                                    <p v-else class="text-sm text-gray-700 dark:text-gray-300 mt-1 whitespace-pre-line">{{ comment.content }}</p>
                                    <div class="mt-3 flex flex-wrap items-center gap-2">
                                        <button
                                            v-for="emoji in reactionOptions"
                                            :key="emoji"
                                            type="button"
                                            class="rounded-full border px-2.5 py-1 text-sm transition-colors"
                                            :class="[
                                                groupedReactions(comment).some((reaction: any) => reaction.emoji === emoji && reaction.reacted)
                                                    ? 'border-indigo-300 bg-indigo-50 text-indigo-700'
                                                    : 'border-gray-200 bg-white text-gray-500 hover:border-indigo-200 hover:text-indigo-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'
                                            ]"
                                            :disabled="reactionProcessing[`${comment.id}:${emoji}`]"
                                            @click="toggleReaction(comment, emoji)"
                                        >
                                            {{ emoji }}
                                        </button>

                                        <button
                                            v-for="reaction in groupedReactions(comment)"
                                            :key="`${comment.id}-${reaction.emoji}`"
                                            type="button"
                                            class="rounded-full border px-2.5 py-1 text-xs font-medium transition-colors"
                                            :class="reaction.reacted ? 'border-indigo-300 bg-indigo-50 text-indigo-700' : 'border-gray-200 bg-white text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300'"
                                            :title="reaction.users.join(', ')"
                                            @click="toggleReaction(comment, reaction.emoji)"
                                        >
                                            {{ reaction.emoji }} {{ reaction.count }}
                                        </button>
                                    </div>
                                    <div v-if="canEditComment(comment)" class="flex items-center gap-3 mt-2">
                                        <button type="button" @click="startEditComment(comment)" class="text-xs text-indigo-600 hover:text-indigo-700">Edit</button>
                                        <button type="button" @click="deleteComment(comment)" class="text-xs text-red-600 hover:text-red-700">Hapus</button>
                                    </div>
                                </div>
                            </div>
                            <p v-if="localTask.comments.length === 0" class="text-sm text-gray-400">Belum ada komentar.</p>
                        </div>
                        <form @submit.prevent="addComment" class="space-y-2">
                            <textarea
                                ref="newCommentEditorRef"
                                v-model="newComment"
                                rows="3"
                                class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white resize-none overflow-hidden"
                                placeholder="Tulis komentar..."
                                @input="onNewCommentInput"
                                @keydown="onNewCommentKeydown"
                            />
                            <p class="text-[11px] text-gray-400">Gunakan `Ctrl+Enter` atau `Cmd+Enter` untuk kirim cepat.</p>
                            <div class="flex justify-end">
                                <button type="submit" class="px-4 py-2 text-sm bg-indigo-600 text-white rounded-lg">Kirim</button>
                            </div>
                        </form>
                    </section>
                </div>

                <aside class="space-y-4">
                    <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                        <h2 class="font-semibold text-gray-900 dark:text-white mb-4">Detail</h2>
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Status</label>
                                <select :value="localTask.status" @change="updateFromSelect($event, 'status')" class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="backlog">Backlog</option>
                                    <option value="todo">To Do</option>
                                    <option value="in_progress">In Progress</option>
                                    <option value="review">Review</option>
                                    <option value="done">Done</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">Prioritas</label>
                                <select :value="localTask.priority" @change="updateFromSelect($event, 'priority')" class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="low">Low</option>
                                    <option value="medium">Medium</option>
                                    <option value="high">High</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-500 mb-1">PIC</label>
                                <select :value="localTask.assigned_to" @change="updateAssignee" class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                                    <option value="">Tanpa PIC</option>
                                    <option v-for="member in members" :key="member.id" :value="member.id">{{ member.name }}</option>
                                </select>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <CalendarDaysIcon class="w-4 h-4 text-gray-400" />
                                <span>Deadline: {{ formatDate(localTask.due_date) }}</span>
                            </div>
                            <div class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                                <CheckCircleIcon class="w-4 h-4 text-gray-400" />
                                <span>Progress: {{ localTask.progress }}%</span>
                            </div>
                        </div>
                    </section>

                    <section class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5">
                        <div class="mb-4 flex items-start justify-between gap-3">
                            <div>
                                <h2 class="font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                                    <PaperClipIcon class="w-5 h-5" />
                                    Attachment
                                </h2>
                                <p class="mt-1 text-xs text-gray-400">Upload file pendukung task tanpa reload halaman.</p>
                            </div>

                            <div v-if="canUploadAttachments" class="shrink-0">
                                <input
                                    ref="attachmentInputRef"
                                    type="file"
                                    multiple
                                    :accept="ATTACHMENT_ACCEPT"
                                    class="hidden"
                                    @change="onAttachmentSelected"
                                />
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-medium text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-60"
                                    :disabled="attachmentUploading"
                                    @click="openAttachmentPicker"
                                >
                                    <PlusIcon class="h-4 w-4" />
                                    {{ attachmentUploading ? 'Mengunggah...' : 'Upload' }}
                                </button>
                            </div>
                        </div>

                        <p class="mb-3 text-xs text-gray-400">
                            Format yang didukung: JPG, PNG, GIF, WEBP, PDF, DOC, DOCX, XLS, XLSX, CSV, PPT, PPTX, TXT, ZIP, RAR. Maksimal 20 MB per file, 10 file per upload.
                        </p>

                        <div
                            v-if="canUploadAttachments"
                            :class="[
                                'mb-4 rounded-xl border border-dashed px-4 py-5 text-center transition-colors',
                                attachmentDragOver
                                    ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-500 dark:bg-indigo-950/40 dark:text-indigo-200'
                                    : 'border-gray-300 bg-gray-50 text-gray-500 dark:border-gray-700 dark:bg-gray-900/40 dark:text-gray-400'
                            ]"
                            @drop="onAttachmentDrop"
                            @dragover="onAttachmentDragOver"
                            @dragleave="onAttachmentDragLeave"
                        >
                            <PaperClipIcon class="mx-auto mb-2 h-6 w-6" />
                            <p class="text-sm font-medium">Tarik file ke sini atau klik Upload</p>
                            <p class="mt-1 text-xs">Multi-file upload didukung seperti Trello.</p>
                        </div>

                        <p v-if="attachmentError" class="mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                            {{ attachmentError }}
                        </p>

                        <div v-if="pendingUploads.length" class="mb-4 space-y-2">
                            <div
                                v-for="upload in pendingUploads"
                                :key="upload.id"
                                class="rounded-lg border border-gray-100 bg-gray-50 px-3 py-2 dark:border-gray-700 dark:bg-gray-900/40"
                            >
                                <div class="mb-1 flex items-center justify-between gap-3">
                                    <p class="truncate text-xs font-medium text-gray-700 dark:text-gray-200">{{ upload.name }}</p>
                                    <span
                                        :class="[
                                            'text-[11px]',
                                            upload.status === 'error'
                                                ? 'text-red-600'
                                                : upload.status === 'done'
                                                    ? 'text-emerald-600'
                                                    : 'text-gray-400'
                                        ]"
                                    >
                                        {{
                                            upload.status === 'error'
                                                ? 'Gagal'
                                                : upload.status === 'done'
                                                    ? 'Selesai'
                                                    : `${upload.progress}%`
                                        }}
                                    </span>
                                </div>
                                <div class="h-1.5 overflow-hidden rounded-full bg-gray-200 dark:bg-gray-700">
                                    <div
                                        :class="[
                                            'h-full rounded-full transition-all',
                                            upload.status === 'error'
                                                ? 'bg-red-500'
                                                : upload.status === 'done'
                                                    ? 'bg-emerald-500'
                                                    : 'bg-indigo-500'
                                        ]"
                                        :style="{ width: `${upload.status === 'error' ? 100 : upload.progress}%` }"
                                    />
                                </div>
                                <p v-if="upload.error" class="mt-1 text-[11px] text-red-600">{{ upload.error }}</p>
                                <div v-if="upload.status === 'error' && canUploadAttachments" class="mt-2 flex justify-end">
                                    <button
                                        type="button"
                                        class="rounded-md bg-red-50 px-2 py-1 text-[11px] font-medium text-red-700 hover:bg-red-100 dark:bg-red-950/40 dark:text-red-200"
                                        @click="retryUpload(upload)"
                                    >
                                        Retry
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div v-if="localTask.attachments.length === 0" class="rounded-lg border border-dashed border-gray-200 px-4 py-4 text-sm text-gray-400 dark:border-gray-700">
                            Belum ada attachment.
                        </div>

                        <draggable
                            v-else
                            v-model="localTask.attachments"
                            item-key="id"
                            :handle="canReorderAttachments ? '.attachment-drag-handle' : undefined"
                            ghost-class="opacity-50"
                            class="space-y-2"
                            @end="reorderAttachments"
                        >
                            <template #item="{ element: attachment }">
                                <div class="rounded-lg border border-gray-100 px-3 py-3 dark:border-gray-700">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="flex min-w-0 flex-1 items-start gap-3">
                                            <button
                                                v-if="canReorderAttachments"
                                                type="button"
                                                class="attachment-drag-handle mt-0.5 shrink-0 cursor-grab text-gray-300 hover:text-gray-500"
                                                title="Geser untuk ubah urutan"
                                            >
                                                <ArrowsUpDownIcon class="h-4 w-4" />
                                            </button>

                                            <div class="min-w-0 flex-1">
                                                <a
                                                    :href="attachment.url"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                    class="block truncate text-sm font-medium text-indigo-600 hover:text-indigo-700"
                                                >
                                                    {{ attachment.original_name }}
                                                </a>
                                                <p class="mt-1 text-xs text-gray-400">
                                                    {{ attachment.formatted_size }}
                                                    <span v-if="attachment.uploader?.name">· {{ attachment.uploader.name }}</span>
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex shrink-0 items-center gap-2">
                                            <a
                                                :href="attachment.url"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="text-xs text-gray-500 hover:text-indigo-600"
                                            >
                                                Buka
                                            </a>
                                            <button
                                                v-if="canDeleteAttachments"
                                                type="button"
                                                class="text-xs text-red-600 hover:text-red-700 disabled:cursor-not-allowed disabled:opacity-60"
                                                :disabled="attachmentDeletingId === attachment.id"
                                                @click="deleteAttachment(attachment)"
                                            >
                                                {{ attachmentDeletingId === attachment.id ? 'Menghapus...' : 'Hapus' }}
                                            </button>
                                        </div>
                                    </div>

                                    <div
                                        v-if="attachment.previewable"
                                        class="mt-3 overflow-hidden rounded-lg border border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50"
                                    >
                                        <img
                                            v-if="attachment.is_image"
                                            :src="attachment.url"
                                            :alt="attachment.original_name"
                                            class="max-h-56 w-full cursor-zoom-in object-contain"
                                            @click="openAttachmentPreview(attachment)"
                                        />
                                        <div v-else-if="attachment.is_pdf" class="relative bg-white">
                                            <iframe
                                                :src="attachment.url"
                                                :title="previewLabel(attachment)"
                                                class="h-44 w-full bg-white"
                                            />
                                            <span class="absolute left-3 top-3 rounded-md bg-red-600 px-2 py-1 text-[10px] font-semibold text-white shadow-sm">
                                                PDF
                                            </span>
                                            <button
                                                type="button"
                                                class="absolute bottom-3 right-3 rounded-md bg-gray-900/80 px-2.5 py-1 text-[11px] font-medium text-white hover:bg-gray-900"
                                                @click="openAttachmentPreview(attachment)"
                                            >
                                                Preview
                                            </button>
                                        </div>
                                    </div>
                                    <a
                                        v-else
                                        :href="attachment.url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="mt-3 flex items-center gap-3 rounded-lg border border-dashed border-gray-200 px-3 py-3 text-xs text-gray-500 transition-colors hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-400"
                                    >
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 text-slate-700 dark:from-gray-700 dark:to-gray-800 dark:text-gray-200">
                                            <DocumentTextIcon class="h-5 w-5" />
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-semibold">{{ previewLabel(attachment) }}</p>
                                            <p class="mt-1 text-[11px] text-gray-400">Klik untuk membuka file</p>
                                        </div>
                                        <span class="rounded-md bg-slate-800 px-2 py-1 text-[10px] font-semibold text-white dark:bg-gray-600">
                                            {{ previewBadgeLabel(attachment) }}
                                        </span>
                                    </a>
                                </div>
                            </template>
                        </draggable>
                        <p v-if="attachmentReordering" class="mt-3 text-xs text-gray-400">Menyimpan urutan attachment...</p>
                    </section>
                </aside>
            </div>
        </div>

        <div
            v-if="previewAttachmentModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-950/75 p-4"
            @click.self="closeAttachmentPreview"
        >
            <div class="relative w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-900">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3 dark:border-gray-800">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-900 dark:text-white">{{ previewAttachmentModal.original_name }}</p>
                        <p class="mt-1 text-xs text-gray-400">{{ previewAttachmentModal.formatted_size }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <a
                            :href="previewAttachmentModal.url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 hover:border-indigo-300 hover:text-indigo-600 dark:border-gray-700 dark:text-gray-300"
                        >
                            Buka File
                        </a>
                        <button
                            type="button"
                            class="rounded-lg bg-gray-900 px-3 py-1.5 text-xs font-medium text-white hover:bg-gray-800 dark:bg-gray-700"
                            @click="closeAttachmentPreview"
                        >
                            Tutup
                        </button>
                    </div>
                </div>

                <div class="max-h-[80vh] overflow-auto bg-gray-100 p-4 dark:bg-gray-950">
                    <img
                        v-if="previewAttachmentModal.is_image"
                        :src="previewAttachmentModal.url"
                        :alt="previewAttachmentModal.original_name"
                        class="mx-auto max-h-[72vh] w-auto max-w-full rounded-xl bg-white object-contain shadow-sm"
                    />
                    <iframe
                        v-else-if="previewAttachmentModal.is_pdf"
                        :src="previewAttachmentModal.url"
                        :title="previewAttachmentModal.original_name"
                        class="h-[72vh] w-full rounded-xl bg-white"
                    />
                </div>
            </div>
        </div>
    </AppLayout>
</template>
