<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePartnerRequest;
use App\Http\Requests\Admin\UpdatePartnerRequest;
use App\Models\Partner;
use App\Support\SafeStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PartnerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'sort_order'),
            'direction' => (string) $request->query('direction', 'asc'),
        ];

        $allowedSorts = ['name', 'sort_order', 'created_at'];
        $sort = in_array($filters['sort'], $allowedSorts, true) ? $filters['sort'] : 'sort_order';
        $direction = in_array($filters['direction'], ['asc', 'desc'], true) ? $filters['direction'] : 'asc';
        $filters['sort'] = $sort;
        $filters['direction'] = $direction;

        $partners = Partner::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where('name', 'like', '%'.$filters['search'].'%');
            })
            ->when(in_array($filters['status'], ['active', 'inactive'], true), function ($query) use ($filters) {
                $query->where('is_active', $filters['status'] === 'active');
            })
            ->when($sort === 'sort_order', function ($query) use ($direction) {
                $query->orderBy('sort_order', $direction)->orderBy('name');
            }, function ($query) use ($sort, $direction) {
                $query->orderBy($sort, $direction);
            })
            ->paginate(10)
            ->withQueryString();

        return view('admin.partners.index', [
            'partners' => $partners,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.partners.create');
    }

    public function store(StorePartnerRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $logoPath = $request->file('logo')->store('partners', 'public');

        try {
            Partner::query()->create([
                'name' => $validated['name'],
                'logo_path' => $logoPath,
                'website_url' => $validated['website_url'] ?? null,
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (Throwable $exception) {
            SafeStorage::delete('public', $logoPath, 'partners');

            throw $exception;
        }

        return redirect()
            ->route('admin.partners.index')
            ->with('success', 'Mitra berhasil ditambahkan.');
    }

    public function edit(Partner $partner): View
    {
        return view('admin.partners.edit', ['partner' => $partner]);
    }

    public function update(UpdatePartnerRequest $request, Partner $partner): RedirectResponse
    {
        $validated = $request->validated();
        $oldLogo = $partner->logo_path;
        $newLogo = null;

        if ($request->hasFile('logo')) {
            $newLogo = $request->file('logo')->store('partners', 'public');
        }

        try {
            DB::transaction(function () use ($partner, $validated, $request, $newLogo) {
                $partner->update([
                    'name' => $validated['name'],
                    'logo_path' => $newLogo ?? $partner->logo_path,
                    'website_url' => $validated['website_url'] ?? null,
                    'description' => $validated['description'] ?? null,
                    'is_active' => $request->boolean('is_active'),
                    'sort_order' => (int) $validated['sort_order'],
                ]);
            });
        } catch (Throwable $exception) {
            if ($newLogo) {
                SafeStorage::delete('public', $newLogo, 'partners');
            }

            throw $exception;
        }

        if ($newLogo && $oldLogo && $newLogo !== $oldLogo) {
            SafeStorage::delete('public', $oldLogo, 'partners');
        }

        return redirect()
            ->route('admin.partners.index')
            ->with('success', 'Mitra berhasil diperbarui.');
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        $partner->delete();

        return redirect()
            ->route('admin.partners.index')
            ->with('success', 'Mitra berhasil dihapus.');
    }
}
