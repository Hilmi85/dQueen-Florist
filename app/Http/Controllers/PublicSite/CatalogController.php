<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Catalog;
use App\Support\SafeStorage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogController extends Controller
{
    public function index(): View
    {
        $catalogs = Catalog::query()
            ->active()
            ->ordered()
            ->paginate(9)
            ->withQueryString();

        return view('public.catalogs.index', [
            'catalogs' => $catalogs,
        ]);
    }

    public function preview(Catalog $catalog): StreamedResponse
    {
        $pdfPath = $this->resolvePublicPdfPath($catalog);

        return Storage::disk('local')->response(
            $pdfPath,
            $this->safeFilename($catalog),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
            'inline',
        );
    }

    public function download(Catalog $catalog): StreamedResponse
    {
        $pdfPath = $this->resolvePublicPdfPath($catalog);

        return Storage::disk('local')->download(
            $pdfPath,
            $this->safeFilename($catalog),
            [
                'Content-Type' => 'application/pdf',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    private function resolvePublicPdfPath(Catalog $catalog): string
    {
        abort_unless($catalog->is_active, 404);

        $pdfPath = SafeStorage::normalize($catalog->pdf_path, 'catalogs/pdf');

        abort_unless($pdfPath && Storage::disk('local')->exists($pdfPath), 404);

        return $pdfPath;
    }

    private function safeFilename(Catalog $catalog): string
    {
        $base = Str::slug($catalog->title);

        return ($base !== '' ? $base : 'katalog').'.pdf';
    }
}
