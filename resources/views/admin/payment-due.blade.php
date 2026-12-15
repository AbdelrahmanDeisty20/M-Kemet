<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ __('admin.brand_name', [], 'ar') }}</title>
    <link rel="icon" href="{{ asset('images/logo.png') }}" />
    <link rel="stylesheet" href="{{ asset('fonts/29lt-zarid-sans/index.css') }}" />
    <style>
        *, *::before, *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            font-family: '29LT Zarid Sans', system-ui, -apple-system, 'Segoe UI', Tahoma, sans-serif;
            background: radial-gradient(circle at top, #e0f2fe 0%, #f5f9ff 55%, #ffffff 100%);
            color: #0f172a;
        }

        .card {
            width: 100%;
            max-width: 520px;
            background: #ffffff;
            border: 1px solid #dbeafe;
            border-top: 4px solid #0284c7;
            border-radius: 20px;
            padding: 40px 32px;
            text-align: center;
            box-shadow: 0 18px 45px rgba(2, 132, 199, 0.08), 0 4px 12px rgba(15, 23, 42, 0.04);
        }

        .logo-wrap {
            width: 96px;
            height: 96px;
            margin: 0 auto 24px;
            border-radius: 22px;
            background: linear-gradient(135deg, #eff8ff 0%, #dbeafe 100%);
            border: 1px solid rgba(56, 189, 248, 0.35);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 14px;
        }

        .logo-wrap img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            display: block;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 14px;
            border-radius: 999px;
            background: #fffbeb;
            border: 1px solid #fde68a;
            color: #b45309;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        h1 {
            margin: 0 0 14px;
            font-size: 24px;
            line-height: 1.5;
            font-weight: 700;
            color: #0f172a;
        }

        p {
            margin: 0;
            font-size: 15px;
            line-height: 1.75;
            color: #64748b;
        }
    </style>
</head>
<body>
    <main class="card">
        <div class="logo-wrap">
            <img src="{{ asset('images/logo.png') }}" alt="{{ __('admin.brand_name', [], 'ar') }}" />
        </div>

        <div class="status-badge">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <span>تنبيه مستحقات</span>
        </div>

        <h1>برجاء دفع باقي المستحقات لشركة الهرم الرابع بمبلغ قدره 20000 ج</h1>

        <p>تم إيقاف لوحة التحكم مؤقتاً لحين استكمال سداد باقي المستحقات المالية.</p>
    </main>
</body>
</html>
