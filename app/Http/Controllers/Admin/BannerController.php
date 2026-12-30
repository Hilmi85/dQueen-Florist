<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBannerRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Models\Banner;
use App\Support\SafeStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class BannerController extends Controller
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

        $banners = Banner::query()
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

        return view('admin.banners.index', [
            'banners' => $banners,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.banners.create');
    }

    public function store(StoreBannerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = $request->file('image')->store('banners', 'public');

        try {
            Banner::query()->create([
                'title' => $validated['title'],
                'subtitle' => $validated['subtitle'] ?? null,
                'image_path' => $imagePath,
                'button_label' => $validated['button_label'] ?? null,
                'button_link' => $validated['button_link'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (Throwable $exception) {
            SafeStorage::delete('public', $imagePath, 'banners');

            throw $exception;
        }

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil ditambahkan.');
    }

    public function edit(Banner $banner): View
    {
        return view('admin.banners.edit', ['banner' => $banner]);
    }

    public function update(UpdateBannerRequest $request, Banner $banner): RedirectResponse
    {
        $validated = $request->validated();
        $oldImage = $banner->image_path;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('banners', 'public');
        }

        try {
            DB::transaction(function () use ($banner, $validated, $request, $newImage) {
                $banner->update([
                    'title' => $validated['title'],
                    'subtitle' => $validated['subtitle'] ?? null,
                    'image_path' => $newImage ?? $banner->image_path,
                    'button_label' => $validated['button_label'] ?? null,
                    'button_link' => $validated['button_link'] ?? null,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => (int) $validated['sort_order'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newImage) {
                SafeStorage::delete('public', $newImage, 'banners');
            }

            throw $exception;
        }

        if ($newImage && $oldImage && $newImage !== $oldImage) {
            SafeStorage::delete('public', $oldImage, 'banners');
        }

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil diperbarui.');
    }

    public function destroy(Banner $banner): RedirectResponse
    {
        $banner->delete();

        return redirect()
            ->route('admin.banners.index')
            ->with('success', 'Banner berhasil dihapus.');
    }
}
