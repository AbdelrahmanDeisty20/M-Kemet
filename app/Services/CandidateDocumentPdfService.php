<?php

namespace App\Services;

use App\Models\Document;
use App\Models\UserProfile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class CandidateDocumentPdfService
{
    /**
     * Document type sort weights so combined PDFs follow a predictable visual order.
     */
    private const TYPE_PRIORITY = [
        'personal_photo' => 1,
        'national_id'    => 2,
        'passport'       => 3,
        'cv'             => 4,
    ];

    /**
     * Build a PDF response payload for a single candidate document.
     *
     * @return array{content: string, filename: string}
     */
    public function buildSingleDocumentPdf(Document $document): array
    {
        $path = $this->resolveLocalPath($document);
        if (! $path) {
            abort(404, __('admin.doc_file_missing'));
        }

        $safeType = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $document->document_type) ?: 'document';
        $filename = "{$safeType}_user_{$document->user_id}.pdf";

        if ($this->isActualPdfFile($path)) {
            return [
                'content'  => (string) file_get_contents($path),
                'filename' => $filename,
            ];
        }

        $tempFiles = [];
        try {
            $embeddableSrc = $this->prepareEmbeddableImage($path, $tempFiles);
            if (! $embeddableSrc) {
                abort(422, __('admin.pdf_image_unreadable'));
            }

            $document->loadMissing(['user.candidateProfile.profession']);
            $user = $document->user;
            $profile = $user?->candidateProfile;

            $items = [[
                'label' => $document->document_type_name,
                'src'   => $embeddableSrc,
            ]];

            return [
                'content'  => $this->renderPdf($user?->name, $user?->phone, $user?->email, $profile?->profession?->title, $items, false),
                'filename' => $filename,
            ];
        } finally {
            $this->cleanupTempFiles($tempFiles);
        }
    }

    /**
     * Build a single PDF containing all uploaded image documents for a candidate profile.
     *
     * @return array{content: string, filename: string}
     */
    public function buildAllImagesPdf(UserProfile $profile): array
    {
        $profile->loadMissing(['user.documents', 'documents', 'profession']);
        $user = $profile->user;

        $docs = ($user?->documents ?? $profile->documents)
            ->filter(fn (Document $doc): bool => $doc->is_image)
            ->sortBy(fn (Document $doc): array => [
                self::TYPE_PRIORITY[$doc->document_type] ?? 99,
                $doc->id,
            ])
            ->values();

        if ($docs->isEmpty()) {
            abort(404, __('admin.no_images_for_pdf'));
        }

        $tempFiles = [];
        try {
            $items = [];
            foreach ($docs as $doc) {
                $path = $this->resolveLocalPath($doc);
                if (! $path || $this->isActualPdfFile($path)) {
                    continue;
                }

                $embeddableSrc = $this->prepareEmbeddableImage($path, $tempFiles);
                if ($embeddableSrc) {
                    $items[] = [
                        'label' => $doc->document_type_name,
                        'src'   => $embeddableSrc,
                    ];
                }
            }

            if ($items === []) {
                abort(404, __('admin.no_images_for_pdf'));
            }

            $filename = "candidate_{$profile->id}_documents.pdf";

            return [
                'content'  => $this->renderPdf($user?->name, $user?->phone, $user?->email, $profile->profession?->title, $items, true),
                'filename' => $filename,
            ];
        } finally {
            $this->cleanupTempFiles($tempFiles);
        }
    }

    /**
     * Resolve the local filesystem path for a stored document, checking configured disk and public fallback.
     */
    public function resolveLocalPath(Document $document): ?string
    {
        if (blank($document->file_path)) {
            return null;
        }

        $disk = $document->disk ?? 'private';
        if (Storage::disk($disk)->exists($document->file_path)) {
            return Storage::disk($disk)->path($document->file_path);
        }

        if ($disk !== 'public' && Storage::disk('public')->exists($document->file_path)) {
            return Storage::disk('public')->path($document->file_path);
        }

        return null;
    }

    /**
     * Render candidate image documents into a UTF-8 Arabic/English mPDF binary string.
     *
     * @param array<int, array{label: string, src: string}> $items
     */
    protected function renderPdf(
        ?string $candidateName,
        ?string $candidatePhone,
        ?string $candidateEmail,
        ?string $professionTitle,
        array $items,
        bool $isBatch,
    ): string {
        $isRtl = app()->getLocale() !== 'en';
        $tempDir = storage_path('app/mpdf-temp');
        File::ensureDirectoryExists($tempDir);

        $mpdf = new Mpdf([
            'mode'          => 'utf-8',
            'format'        => 'A4',
            'margin_left'   => 12,
            'margin_right'  => 12,
            'margin_top'    => 12,
            'margin_bottom' => 12,
            'tempDir'       => $tempDir,
        ]);

        $mpdf->autoScriptToLang = true;
        $mpdf->autoLangToFont = true;
        $mpdf->SetDirectionality($isRtl ? 'rtl' : 'ltr');

        $html = view('pdf.candidate-documents', [
            'isRtl'           => $isRtl,
            'isBatch'         => $isBatch,
            'candidateName'   => $candidateName ?: '-',
            'candidatePhone'  => $candidatePhone ?: '-',
            'candidateEmail'  => $candidateEmail ?: '-',
            'professionTitle' => $professionTitle,
            'items'           => $items,
        ])->render();

        $mpdf->WriteHTML($html);

        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * Determine whether the file at the given path is already a PDF.
     */
    protected function isActualPdfFile(string $path): bool
    {
        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf') {
            return true;
        }

        $handle = @fopen($path, 'rb');
        if (! $handle) {
            return false;
        }

        $header = (string) fread($handle, 5);
        fclose($handle);

        return $header === '%PDF-';
    }

    /**
     * Normalize any GD-supported image format (including WebP/BMP/AVIF/EXIF-rotated JPEGs)
     * into an mPDF-compatible file path, registering temporary files for cleanup.
     *
     * @param array<int, string> $tempFiles
     */
    protected function prepareEmbeddableImage(string $path, array &$tempFiles): ?string
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if ($ext === 'svg') {
            return $path;
        }

        $imageInfo = @getimagesize($path);
        $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';

        // Direct fast-path for clean PNG/GIF and non-rotated JPEGs
        if ($mime === 'image/png' || $mime === 'image/gif') {
            return $path;
        }

        if ($mime === 'image/jpeg') {
            $orientation = $this->readJpegExifOrientation($path);
            if ($orientation === null || $orientation === 1) {
                return $path;
            }
        }

        $gdImage = $this->loadGdImage($path, $mime);
        if (! $gdImage) {
            return null;
        }

        if ($mime === 'image/jpeg') {
            $gdImage = $this->applyExifOrientation($gdImage, $path);
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'mk_pdf_img_');
        if ($tmpFile === false) {
            imagedestroy($gdImage);

            return null;
        }

        $targetPath = $tmpFile . '.png';
        @unlink($tmpFile);

        imagealphablending($gdImage, false);
        imagesavealpha($gdImage, true);
        $saved = @imagepng($gdImage, $targetPath);
        imagedestroy($gdImage);

        if (! $saved) {
            @unlink($targetPath);

            return null;
        }

        $tempFiles[] = $targetPath;

        return $targetPath;
    }

    /**
     * Load an image resource with GD across JPEG, PNG, GIF, WebP, BMP, AVIF, or raw strings.
     */
    protected function loadGdImage(string $path, string $mime): mixed
    {
        $resource = match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false,
            'image/png'  => function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false,
            'image/gif'  => function_exists('imagecreatefromgif') ? @imagecreatefromgif($path) : false,
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false,
            'image/bmp', 'image/x-ms-bmp' => function_exists('imagecreatefrombmp') ? @imagecreatefrombmp($path) : false,
            'image/avif' => function_exists('imagecreatefromavif') ? @imagecreatefromavif($path) : false,
            default      => false,
        };

        if ($resource !== false) {
            return $resource;
        }

        $raw = @file_get_contents($path);

        return $raw !== false ? @imagecreatefromstring($raw) : false;
    }

    protected function readJpegExifOrientation(string $path): ?int
    {
        if (! function_exists('exif_read_data')) {
            return null;
        }

        $exif = @exif_read_data($path);

        return is_array($exif) && isset($exif['Orientation']) ? (int) $exif['Orientation'] : null;
    }

    protected function applyExifOrientation(mixed $image, string $path): mixed
    {
        $orientation = $this->readJpegExifOrientation($path);
        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated !== false) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * @param array<int, string> $tempFiles
     */
    protected function cleanupTempFiles(array $tempFiles): void
    {
        foreach ($tempFiles as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }
    }
}
