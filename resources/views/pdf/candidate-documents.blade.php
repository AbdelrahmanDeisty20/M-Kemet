<!DOCTYPE html>
<html lang="{{ $isRtl ? 'ar' : 'en' }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8" />
    <style>
        body {
            font-family: dejavusans, sans-serif;
            color: #0f172a;
            font-size: 11px;
            line-height: 1.5;
        }

        .header-box {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            background-color: #f0f9ff;
            border: 1px solid #bae6fd;
            border-bottom: 3px solid #0284c7;
        }

        .header-box td {
            padding: 10px 12px;
        }

        .brand-title {
            font-size: 14px;
            font-weight: bold;
            color: #0369a1;
            margin-bottom: 2px;
        }

        .sheet-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
        }

        .candidate-meta {
            margin-top: 6px;
            font-size: 10px;
            color: #334155;
        }

        .meta-sep {
            color: #94a3b8;
        }

        .doc-card {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
            border: 1px solid #dbeafe;
            background-color: #f8fbff;
            page-break-inside: avoid;
        }

        .doc-label-cell {
            width: 30%;
            padding: 12px;
            background-color: #eff6ff;
            border-{{ $isRtl ? 'left' : 'right' }}: 1px solid #dbeafe;
            vertical-align: middle;
            text-align: {{ $isRtl ? 'right' : 'left' }};
        }

        .doc-label {
            font-size: 13px;
            font-weight: bold;
            color: #0369a1;
        }

        .doc-image-cell {
            width: 70%;
            padding: 10px;
            background-color: #ffffff;
            text-align: center;
            vertical-align: middle;
        }

        .doc-img {
            max-width: 118mm;
            max-height: {{ $isBatch ? '72mm' : '185mm' }};
            border: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <table class="header-box" cellspacing="0" cellpadding="0">
        <tr>
            <td>
                <div class="brand-title">M-Kemet | منصة أم كميت</div>
                <div class="sheet-title">
                    {{ $isBatch ? __('admin.pdf_doc_sheet_title') : __('admin.pdf_single_doc_title') }}
                </div>
                <div class="candidate-meta">
                    <strong>{{ __('admin.full_name') }}:</strong> {{ $candidateName }}
                    <span class="meta-sep"> | </span>
                    <strong>{{ __('admin.phone') }}:</strong> <span dir="ltr">{{ $candidatePhone }}</span>
                    @if ($candidateEmail && $candidateEmail !== '-')
                        <span class="meta-sep"> | </span>
                        <strong>{{ __('admin.email') }}:</strong> <span dir="ltr">{{ $candidateEmail }}</span>
                    @endif
                    @if ($professionTitle)
                        <span class="meta-sep"> | </span>
                        <strong>{{ __('admin.main_profession') }}:</strong> {{ $professionTitle }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    @foreach ($items as $item)
        <table class="doc-card" cellspacing="0" cellpadding="0">
            <tr>
                <td class="doc-label-cell">
                    <div class="doc-label">{{ $item['label'] }}:</div>
                </td>
                <td class="doc-image-cell">
                    <img src="{{ $item['src'] }}" class="doc-img" />
                </td>
            </tr>
        </table>
    @endforeach
</body>
</html>
