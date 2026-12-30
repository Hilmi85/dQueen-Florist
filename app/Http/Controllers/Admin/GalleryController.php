<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGalleryRequest;
use App\Http\Requests\Admin\UpdateGalleryRequest;
use App\Models\GalleryItem;
use App\Support\SafeStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class GalleryController extends Controller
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

        $galleryItems = GalleryItem::query()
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

        return view('admin.gallery.index', [
            'galleryItems' => $galleryItems,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.gallery.create');
    }

    public function store(StoreGalleryRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = $request->file('image')->store('gallery', 'public');

        try {
            GalleryItem::query()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'image_path' => $imagePath,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (Throwable $exception) {
            SafeStorage::delete('public', $imagePath, 'gallery');

            throw $exception;
        }

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Item galeri berhasil ditambahkan.');
    }

    public function edit(GalleryItem $gallery): View
    {
        return view('admin.gallery.edit', ['galleryItem' => $gallery]);
    }

    public function update(UpdateGalleryRequest $request, GalleryItem $gallery): RedirectResponse
    {
        $validated = $request->validated();
        $oldImage = $gallery->image_path;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('gallery', 'public');
        }

        try {
            DB::transaction(function () use ($gallery, $validated, $request, $newImage) {
                $gallery->update([
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'image_path' => $newImage ?? $gallery->image_path,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => (int) $validated['sort_order'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newImage) {
                SafeStorage::delete('public', $newImage, 'gallery');
            }

            throw $exception;
        }

        if ($newImage && $oldImage && $newImage !== $oldImage) {
            SafeStorage::delete('public', $oldImage, 'gallery');
        }

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Item galeri berhasil diperbarui.');
    }

    public function destroy(GalleryItem $gallery): RedirectResponse
    {
        $gallery->delete();

        return redirect()
            ->route('admin.gallery.index')
            ->with('success', 'Item galeri berhasil dihapus.');
    }
}
