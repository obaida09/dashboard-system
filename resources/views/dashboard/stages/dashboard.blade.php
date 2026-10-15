<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم الأكاديمية - @yield('title', 'الرئيسية')</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts: Tajawal -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

<div class="flex min-h-screen">
    <!-- الشريط الجانبي Sidebar -->
    <aside class="w-64 bg-slate-900 text-white flex flex-col justify-between hidden md:flex shrink-0">
        <div>
            <!-- الشعار -->
            <div class="p-6 border-b border-slate-800 flex items-center space-x-3 space-x-reverse">
                <div class="w-10 h-10 bg-indigo-600 rounded-xl flex items-center justify-center text-white text-xl">
                    <i class="fa-solid fa-graduation-cap"></i>
                </div>
                <div>
                    <h1 class="font-bold text-lg leading-tight">النظام الأكاديمي</h1>
                    <span class="text-xs text-slate-400">نظام التعرف على الوجوه</span>
                </div>
            </div>

            <!-- روابط التنقل -->
            <nav class="p-4 space-y-1.5">
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-xl transition font-medium">
                    <i class="fa-solid fa-chart-pie w-5"></i>
                    <span>نظرة عامة</span>
                </a>
                <a href="{{ route('dashboard.students.index') }}" class="flex items-center gap-3 px-4 py-3 bg-indigo-600 text-white rounded-xl font-medium shadow-lg shadow-indigo-600/30">
                    <i class="fa-solid fa-users w-5"></i>
                    <span>إدارة الطلاب</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-xl transition font-medium">
                    <i class="fa-solid fa-camera-rotate w-5"></i>
                    <span>بصمات الوجوه</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-xl transition font-medium">
                    <i class="fa-solid fa-clipboard-user w-5"></i>
                    <span>سجل الحضور</span>
                </a>
                <a href="#" class="flex items-center gap-3 px-4 py-3 text-slate-300 hover:bg-slate-800 hover:text-white rounded-xl transition font-medium">
                    <i class="fa-solid fa-gear w-5"></i>
                    <span>إعدادات النظام</span>
                </a>
            </nav>
        </div>

        <!-- معلومات المستخدم المسجل -->
        <div class="p-4 border-t border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center font-bold text-indigo-400">
                    م
                </div>
                <div class="overflow-hidden">
                    <p class="text-sm font-semibold truncate">مقرر القسم</p>
                    <p class="text-xs text-slate-400 truncate">مستوى الوصول: إدارة</p>
                </div>
            </div>
        </div>
    </aside>

    <!-- المحتوى الرئيسي Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- شريط علوي Navbar -->
        <header class="bg-white border-b border-slate-200 px-6 py-4 flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <button class="md:hidden text-slate-500 hover:text-slate-700">
                    <i class="fa-solid fa-bars text-xl"></i>
                </button>
                <h2 class="text-xl font-bold text-slate-800">@yield('page_title', 'لوحة التحكم')</h2>
            </div>

            <div class="flex items-center gap-4">
                <button class="p-2 text-slate-500 hover:text-indigo-600 rounded-full hover:bg-slate-100 transition relative">
                    <i class="fa-regular fa-bell text-lg"></i>
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full"></span>
                </button>
            </div>
        </header>

        <!-- مساحة الصفحات -->
        <main class="p-6 lg:p-8 flex-1">
            @if(session('success'))
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

</body>
</html>