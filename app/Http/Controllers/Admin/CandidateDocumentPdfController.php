<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\UserProfile;
use App\Services\CandidateDocumentPdfService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CandidateDocumentPdfController extends Controller
{
    public function __construct(protected CandidateDocumentPdfService $pdfService)
    {
    }

    /**
     * Download a single candidate image (or PDF) document as a PDF file.
     */
    public function single(Request $request, Document $document): Response
    {
        $this->authorizeAdmin($request);

        return $this->pdfResponse($this->pdfService->buildSingleDocumentPdf($document));
    }

    /**
     * Download all uploaded image documents for a candidate profile in one PDF file.
     */
    public function allImages(Request $request, UserProfile $userProfile): Response
    {
        $this->authorizeAdmin($request);

        return $this->pdfResponse($this->pdfService->buildAllImagesPdf($userProfile));
    }

    protected function authorizeAdmin(Request $request): void
    {
        $user = $request->user();
        abort_unless(
            $user && ($user->user_type === 'admin' || $user->hasAnyRole(['super_admin', 'admin'])),
            403
        );
    }

    /**
     * @param array{content: string, filename: string} $pdf
     */
    protected function pdfResponse(array $pdf): Response
    {
        return response($pdf['content'], 200, [
            'Content-Type'           => 'application/pdf',
            'Content-Disposition'    => 'attachment; filename="' . $pdf['filename'] . '"',
            'Content-Length'         => (string) strlen($pdf['content']),
            'Cache-Control'          => 'private, no-transform, no-store, must-revalidate',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
