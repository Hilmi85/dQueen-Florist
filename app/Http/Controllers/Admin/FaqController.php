<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFaqRequest;
use App\Http\Requests\Admin\UpdateFaqRequest;
use App\Models\Faq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'search' => trim((string) $request->query('search', '')),
            'status' => (string) $request->query('status', ''),
            'sort' => (string) $request->query('sort', 'sort_order'),
            'direction' => (string) $request->query('direction', 'asc'),
        ];

        $allowedSorts = ['question', 'sort_order', 'created_at'];
        $sort = in_array($filters['sort'], $allowedSorts, true) ? $filters['sort'] : 'sort_order';
        $direction = in_array($filters['direction'], ['asc', 'desc'], true) ? $filters['direction'] : 'asc';
        $filters['sort'] = $sort;
        $filters['direction'] = $direction;

        $faqs = Faq::query()
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $query->where('question', 'like', '%'.$filters['search'].'%');
            })
            ->when(in_array($filters['status'], ['active', 'inactive'], true), function ($query) use ($filters) {
                $query->where('is_active', $filters['status'] === 'active');
            })
            ->when($sort === 'sort_order', function ($query) use ($direction) {
                $query->orderBy('sort_order', $direction)->orderBy('question');
            }, function ($query) use ($sort, $direction) {
                $query->orderBy($sort, $direction);
            })
            ->paginate(10)
            ->withQueryString();

        return view('admin.faqs.index', [
            'faqs' => $faqs,
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.faqs.create');
    }

    public function store(StoreFaqRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Faq::query()->create([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ berhasil ditambahkan.');
    }

    public function edit(Faq $faq): View
    {
        return view('admin.faqs.edit', ['faq' => $faq]);
    }

    public function update(UpdateFaqRequest $request, Faq $faq): RedirectResponse
    {
        $validated = $request->validated();

        $faq->update([
            'question' => $validated['question'],
            'answer' => $validated['answer'],
            'is_active' => $request->boolean('is_active'),
            'sort_order' => (int) $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ berhasil diperbarui.');
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'FAQ berhasil dihapus.');
    }
}
