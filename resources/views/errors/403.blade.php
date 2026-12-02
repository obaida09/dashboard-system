<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — غير مصرح بالوصول</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Tahoma, sans-serif;
            background: #f1f5f9;
            color: #0f172a;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            max-width: 460px;
            width: 100%;
            padding: 36px 28px;
            text-align: center;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.08);
        }
        .badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 72px;
            height: 72px;
            border-radius: 18px;
            background: #fef2f2;
            color: #dc2626;
            font-size: 26px;
            font-weight: 800;
            margin-bottom: 18px;
            border: 1px solid #fecaca;
        }
        h1 {
            font-size: 20px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 10px;
        }
        p {
            font-size: 14px;
            line-height: 1.7;
            color: #475569;
            margin-bottom: 24px;
        }
        .actions {
            display: flex;
            justify-content: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .btn {
            text-decoration: none;
            padding: 10px 20px;
            border-radius: 12px;
            font-size: 13px;
            font-weight: 700;
            transition: opacity 0.15s ease;
        }
        .btn:hover { opacity: 0.9; }
        .btn-primary { background: #4f46e5; color: #ffffff; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
    </style>
</head>
<body>
    <div class="card">
        <div class="badge">403</div>
        <h1>الوصول غير مصرح به</h1>
        <p>
            {{ $message ?? ($exception?->getMessage() ?: 'عذراً، لا تملك الصلاحيات الكافية للوصول إلى هذه الصفحة أو تنفيذ هذا الإجراء.') }}
        </p>
        <div class="actions">
            <a href="{{ route('dashboard.index') }}" class="btn btn-primary">العودة للوحة التحكم</a>
            <a href="javascript:history.back()" class="btn btn-secondary">الصفحة السابقة</a>
        </div>
    </div>
</body>
</html>