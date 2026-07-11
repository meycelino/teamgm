<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskAttachment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class TaskAttachmentController extends Controller
{
    private const ALLOWED_EXTENSIONS = 'jpg,jpeg,png,gif,webp,pdf,doc,docx,xls,xlsx,csv,ppt,pptx,txt,zip,rar';

    public function show(Request $request, Task $task, TaskAttachment $attachment): BinaryFileResponse
    {
        $this->authorize('view', $task);
        abort_unless($attachment->task_id === $task->id, 404);
        abort_unless(Storage::disk('public')->exists($attachment->path), 404);

        return response()->file(Storage::disk('public')->path($attachment->path), [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => sprintf('inline; filename="%s"', addslashes($attachment->original_name)),
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $this->authorize('uploadAttachment', $task);

        $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'required|file|max:20480|mimes:'.self::ALLOWED_EXTENSIONS,
        ], [
            'files.required' => 'Pilih minimal satu file untuk diunggah.',
            'files.array' => 'Format upload attachment tidak valid.',
            'files.min' => 'Pilih minimal satu file untuk diunggah.',
            'files.max' => 'Maksimal 10 file dalam satu kali upload.',
            'files.*.file' => 'Setiap attachment harus berupa file yang valid.',
            'files.*.max' => 'Ukuran setiap file maksimal 20 MB.',
            'files.*.mimes' => 'Format file harus salah satu dari: jpg, jpeg, png, gif, webp, pdf, doc, docx, xls, xlsx, csv, ppt, pptx, txt, zip, rar.',
        ]);

        $attachments = collect($request->file('files', []))
            ->map(function ($file) use ($request, $task) {
                $path = $file->store("attachments/tasks/{$task->id}", 'public');

                return $task->attachments()->create([
                    'uploaded_by' => $request->user()->id,
                    'filename' => basename($path),
                    'original_name' => $file->getClientOriginalName(),
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'path' => $path,
                    'sort_order' => ((int) $task->attachments()->withTrashed()->max('sort_order')) + 1,
                ]);
            })
            ->values();

        $attachments = TaskAttachment::query()
            ->with('uploader:id,name,avatar')
            ->whereKey($attachments->pluck('id'))
            ->get()
            ->values();

        return response()->json([
            'attachments' => $attachments,
        ], 201);
    }

    public function reorder(Request $request, Task $task): JsonResponse
    {
        $this->authorize('reorderAttachment', $task);

        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'required|integer',
        ]);

        $attachments = $task->attachments()->whereIn('id', $validated['ids'])->get()->keyBy('id');
        abort_unless($attachments->count() === count($validated['ids']), 404);

        foreach (array_values($validated['ids']) as $index => $id) {
            $attachments[$id]->update([
                'sort_order' => $index,
            ]);
        }

        return response()->json([
            'ok' => true,
        ]);
    }

    public function destroy(Request $request, Task $task, TaskAttachment $attachment): JsonResponse
    {
        $this->authorize('deleteAttachment', $task);
        abort_unless($attachment->task_id === $task->id, 404);

        Storage::disk('public')->delete($attachment->path);
        $attachment->delete();

        return response()->json(['ok' => true]);
    }
}
