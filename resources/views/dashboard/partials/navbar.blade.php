<header class="sticky top-0 z-10 bg-white/90 backdrop-blur-md border-b border-slate-200 px-6 h-20 flex items-center justify-between shadow-sm">

    <!-- القسم الأيمن: زر الموبايل + عنوان الصفحة ومسارها -->
    <div class="flex items-center gap-4">
        <button @click="sidebarOpen = true" class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 lg:hidden focus:outline-none">
            <i class="fa-solid fa-bars-staggered text-xl"></i>
        </button>

        <div>
            <h1 class="text-lg md:text-xl font-extrabold text-slate-800">@yield('page_title', 'لوحة التحكم')</h1>
            <nav class="hidden sm:flex items-center gap-1.5 text-xs text-slate-500 mt-0.5">
                <a href="{{ url('/dashboard') }}" class="hover:text-indigo-600">الرئيسية</a>
                <span>/</span>
                <span class="text-indigo-600 font-medium">@yield('breadcrumb', 'الإدارة')</span>
            </nav>
        </div>
    </div>

    <!-- القسم الأيسر: البحث السريع + حالة الذكاء الاصطناعي + الإشعارات + الحساب -->
    <div class="flex items-center gap-3 md:gap-5">

        <!-- مؤشر حالة الربط مع قاعدة بيانات بايثون -->
        <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-semibold">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span>SQLite AI متصلة</span>
        </div>

        <!-- زر الإشعارات المنسدل -->
        <div class="relative" x-data="{ notifOpen: false }">
            <button @click="notifOpen = !notifOpen" class="relative p-2.5 rounded-xl text-slate-600 hover:bg-slate-100 transition">
                <i class="fa-regular fa-bell text-lg"></i>
                <span class="absolute top-2 right-2 w-2 h-2 bg-rose-500 rounded-full"></span>
            </button>

            <!-- قائمة الإشعارات -->
            <div x-show="notifOpen" x-cloak @click.away="notifOpen = false"
                 class="absolute left-0 mt-3 w-80 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50">
                <div class="px-4 py-2.5 border-b border-slate-100 flex items-center justify-between">
                    <span class="font-bold text-sm text-slate-800">التنبيهات الأخيرة</span>
                    <span class="text-xs text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded-md font-semibold">نظام الرؤية</span>
                </div>
                <div class="max-h-60 overflow-y-auto divide-y divide-slate-100 text-xs">
                    <div class="p-3.5 hover:bg-slate-50 transition">
                        <p class="font-semibold text-slate-700">تم رصد طلاب جدد بأسماء افتراضية</p>
                        <p class="text-slate-400 mt-1">يرجى مراجعة قسم الطلاب لتثبيت أسمائهم الرسمية.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- قائمة المستخدم المنسدلة -->
        <div class="relative border-r border-slate-200 pr-4" x-data="{ userMenu: false }">
            <button @click="userMenu = !userMenu" class="flex items-center gap-2.5 focus:outline-none">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white font-bold flex items-center justify-center shadow-sm">
                    م
                </div>
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-bold text-slate-800 leading-none">أدمن النظام</p>
                    <p class="text-[11px] text-slate-500 mt-1">قسم هندسة الذكاء الاصطناعي</p>
                </div>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400"></i>
            </button>

            <div x-show="userMenu" x-cloak @click.away="userMenu = false"
                 class="absolute left-0 mt-3 w-48 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 text-sm">
                <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50">
                    <i class="fa-regular fa-user text-slate-400"></i> الملف الشخصي
                </a>
                <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50">
                    <i class="fa-solid fa-gear text-slate-400"></i> الإعدادات
                </a>
                <div class="border-t border-slate-100 my-1"></div>
                <a href="#" class="flex items-center gap-2.5 px-4 py-2 text-rose-600 hover:bg-rose-50 font-medium">
                    <i class="fa-solid fa-power-off"></i> تسجيل الخروج
                </a>
            </div>
        </div>

    </div>
</header>