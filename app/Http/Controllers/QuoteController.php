<?php

namespace App\Http\Controllers;

use App\Models\Quote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class QuoteController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Quote::class);

        if (!Schema::hasTable('quotes')) {
            return Inertia::render('Quote/Index', [
                'quotes' => [],
                'migrationMissing' => true,
            ]);
        }

        return Inertia::render('Quote/Index', [
            'quotes' => Quote::query()
                ->orderByDesc('is_active')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(),
            'migrationMissing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', Quote::class);

        if (!Schema::hasTable('quotes')) {
            return back()->with('error', 'Tabel quotes belum tersedia. Jalankan migration terlebih dahulu.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:500',
            'author' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        Quote::create([
            ...$validated,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? ((Quote::max('sort_order') ?? -1) + 1),
            'created_by' => $request->user()->id,
        ]);

        return back()->with('success', 'Quote berhasil ditambahkan.');
    }

    public function update(Request $request, Quote $quote): RedirectResponse
    {
        $this->authorize('update', $quote);

        if (!Schema::hasTable('quotes')) {
            return back()->with('error', 'Tabel quotes belum tersedia. Jalankan migration terlebih dahulu.');
        }

        $validated = $request->validate([
            'content' => 'required|string|max:500',
            'author' => 'nullable|string|max:100',
            'is_active' => 'boolean',
            'sort_order' => 'required|integer|min:0',
        ]);

        $quote->update($validated);

        return back()->with('success', 'Quote berhasil diperbarui.');
    }

    public function destroy(Quote $quote): RedirectResponse
    {
        $this->authorize('delete', $quote);

        if (!Schema::hasTable('quotes')) {
            return back()->with('error', 'Tabel quotes belum tersedia. Jalankan migration terlebih dahulu.');
        }

        $quote->delete();

        return back()->with('success', 'Quote dihapus.');
    }
}
