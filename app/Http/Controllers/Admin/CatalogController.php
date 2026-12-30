<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCatalogRequest;
use App\Http\Requests\Admin\UpdateCatalogRequest;
use App\Models\Catalog;
use App\Support\SafeStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'sort_order'),
            'direction' => (string) $request->query('direction', 'asc'),
        ];

        $allowedSorts = ['title', 'sort_order', 'created_at'];
        $sort = in_array($filters['sort'], $allowedSorts, true) ? $filters['sort'] : 'sort_order';
        $direction = in_array($filters['direction'], ['asc', 'desc'], true) ? $filters['direction'] : 'asc';
        $filters['sort'] = $sort;
        $filters['direction'] = $direction;

        $catalogs = Catalog::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where('title', 'like', '%'.$filters['search'].'%');
            })
            ->when(in_array($filters['status'], ['active', 'inactive'], true), function ($query) use ($filters) {
                $query->where('is_active', $filters['status'] === 'active');
            })
            ->when($sort === 'sort_order', function ($query) use ($direction) {
                $query->orderBy('sort_order', $direction)->orderBy('title');
            }, function ($query) use ($sort, $direction) {
                $query->orderBy($sort, $direction);
            })
            ->paginate(10)
            ->withQueryString();

        return view('admin.catalogs.index', [
            'catalogs' => $catalogs,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.catalogs.create');
    }

    public function store(StoreCatalogRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $pdfPath = $request->file('pdf')->store('catalogs/pdf', 'local');
        $thumbnailPath = $request->hasFile('thumbnail')
            ? $request->file('thumbnail')->store('catalogs/thumbnails', 'public')
            : null;

        try {
            Catalog::query()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'pdf_path' => $pdfPath,
                'thumbnail_path' => $thumbnailPath,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (Throwable $exception) {
            SafeStorage::delete('local', $pdfPath, 'catalogs/pdf');

            if ($thumbnailPath) {
                SafeStorage::delete('public', $thumbnailPath, 'catalogs/thumbnails');
            }

            throw $exception;
        }

        return redirect()
            ->route('admin.catalogs.index')
            ->with('success', 'Katalog berhasil ditambahkan.');
    }

    public function edit(Catalog $catalog): View
    {
        return view('admin.catalogs.edit', ['catalog' => $catalog]);
    }

    public function update(UpdateCatalogRequest $request, Catalog $catalog): RedirectResponse
    {
        $validated = $request->validated();
        $oldPdf = $catalog->pdf_path;
        $oldThumbnail = $catalog->thumbnail_path;
        $newPdf = null;
        $newThumbnail = null;

        if ($request->hasFile('pdf')) {
            $newPdf = $request->file('pdf')->store('catalogs/pdf', 'local');
        }

        if ($request->hasFile('thumbnail')) {
            $newThumbnail = $request->file('thumbnail')->store('catalogs/thumbnails', 'public');
        }

        try {
            DB::transaction(function () use ($catalog, $validated, $request, $newPdf, $newThumbnail) {
                $catalog->update([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'pdf_path' => $newPdf ?? $catalog->pdf_path,
                    'thumbnail_path' => $newThumbnail ?? $catalog->thumbnail_path,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => (int) $validated['sort_order'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newPdf) {
                SafeStorage::delete('local', $newPdf, 'catalogs/pdf');
            }

            if ($newThumbnail) {
                SafeStorage::delete('public', $newThumbnail, 'catalogs/thumbnails');
            }

            throw $exception;
        }

        if ($newPdf && $oldPdf && $newPdf !== $oldPdf) {
            SafeStorage::delete('local', $oldPdf, 'catalogs/pdf');
        }

        if ($newThumbnail && $oldThumbnail && $newThumbnail !== $oldThumbnail) {
            SafeStorage::delete('public', $oldThumbnail, 'catalogs/thumbnails');
        }

        return redirect()
            ->route('admin.catalogs.index')
            ->with('success', 'Katalog berhasil diperbarui.');
    }

    public function destroy(Catalog $catalog): RedirectResponse
    {
        $catalog->delete();

        return redirect()
            ->route('admin.catalogs.index')
            ->with('success', 'Katalog berhasil dihapus.');
    }

    public function preview(Catalog $catalog): StreamedResponse
    {
        $pdfPath = SafeStorage::normalize($catalog->pdf_path, 'catalogs/pdf');

        abort_unless(
            $pdfPath && Storage::disk('local')->exists($pdfPath),
            404,
            'File PDF katalog tidak ditemukan.',
        );

        $filename = (Str::slug($catalog->title) ?: 'katalog').'.pdf';

        return Storage::disk('local')->response($pdfPath, $filename, [
            'Content-Type' => 'application/pdf',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
