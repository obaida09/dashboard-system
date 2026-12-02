<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>لوحة التحكم الأكاديمية | @yield('title', 'الرئيسية')</title>

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- Alpine.js للتفاعلية والقوائم المنسدلة -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- خط تجوال العربي -->
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Tajawal', sans-serif; }
        [x-cloak] { display: none !important; }
        /* تخصيص شريط التمرير للسلايد بار */
        .sidebar-scroll::-webkit-scrollbar { width: 5px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('css/smooth-actions.css') }}">
</head>
<body class="bg-slate-100 text-slate-800 antialiased selection:bg-indigo-600 selection:text-white" x-data="{ sidebarOpen: false }">

    <div class="flex h-screen overflow-hidden">

        <!-- 1. استدعاء السلايد بار الجانبي (Sidebar) -->
        @include('dashboard.partials.sidebar')

        <!-- منطقة المحتوى الكاملة (Navbar + Main + Footer) -->
        <div class="relative flex flex-col flex-1 overflow-y-auto overflow-x-hidden">

            <!-- 2. استدعاء الشريط العلوي (Navbar) -->
            @include('dashboard.partials.navbar')

            <!-- 3. المحتوى المتغير لكل صفحة (Main Content) -->
            <main class="w-full flex-grow p-6 lg:p-8">
                <!-- رسالة النجاح -->
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show" class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-xl"></i>
                            <span class="font-medium">{{ session('success') }}</span>
                        </div>
                        <button @click="show = false" class="text-emerald-600 hover:text-emerald-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif

                <!-- رسالة الخطأ -->
                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show" class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-exclamation text-rose-600 text-xl"></i>
                            <span class="font-medium">{{ session('error') }}</span>
                        </div>
                        <button @click="show = false" class="text-rose-600 hover:text-rose-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif

                <!-- رسالة المعلومات -->
                @if(session('info'))
                    <div x-data="{ show: true }" x-show="show" class="mb-6 p-4 rounded-xl bg-sky-50 border border-sky-200 text-sky-800 flex items-center justify-between shadow-sm">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-circle-info text-sky-600 text-xl"></i>
                            <span class="font-medium">{{ session('info') }}</span>
                        </div>
                        <button @click="show = false" class="text-sky-600 hover:text-sky-900">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                @endif

                <!-- أخطاء التحقق من المدخلات -->
                @if($errors->any())
                    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 shadow-sm">
                        <div class="flex items-center gap-2 font-bold mb-2">
                            <i class="fa-solid fa-triangle-exclamation text-red-600"></i>
                            <span>يرجى تصحيح الأخطاء التالية:</span>
                        </div>
                        <ul class="list-disc list-inside text-sm space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- محتوى الصفحة الفرعية يظهر هنا -->
                @yield('content')
            </main>

            <!-- 4. استدعاء الفوتر (Footer) -->
            @include('dashboard.partials.footer')

        </div>
    </div>

    @stack('scripts')
    <script src="{{ asset('js/smooth-actions.js') }}" defer></script>
</body>
</html>