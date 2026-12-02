@php
    $authUser = auth()->user();$roleLabels = [
        'admin'       => 'مدير النظام',
        'coordinator' => 'مقرر / رئيس قسم',
        'lecturer'    => 'تدريسي',
        'operator'    => 'فني بث وذكاء اصطناعي',
    ];
    $authRoleName = $authUser?->roles->first()?->name ?? $authUser?->role ?? '';
    $authRoleLabel =$roleLabels[$authRoleName] ?? ($authRoleName ?: 'مستخدم');
    $authSubTitle = $authUser?->department?->name ?? $authRoleLabel;
    $authInitial = mb_substr($authUser?->name ?? 'م', 0, 1);
@endphp

<header class="sticky top-0 z-10 bg-white/90 backdrop-blur-md border-b border-slate-200 px-6 h-20 flex items-center justify-between shadow-sm">

    <!-- القسم الأيمن: زر الموبايل + عنوان الصفحة ومسارها -->
    <div class="flex items-center gap-4">
        <button @click="sidebarOpen = true" class="p-2 rounded-xl text-slate-600 hover:bg-slate-100 lg:hidden focus:outline-none">
            <i class="fa-solid fa-bars-staggered text-xl"></i>
        </button>

        <div>
            <h1 class="text-lg md:text-xl font-extrabold text-slate-800">@yield('page_title', 'لوحة التحكم')</h1>
            <nav class="hidden sm:flex items-center gap-1.5 text-xs text-slate-500 mt-0.5">
                <a href="{{ route('dashboard.index') }}" class="hover:text-indigo-600">الرئيسية</a>
                <span>/</span>
                <span class="text-indigo-600 font-medium">@yield('breadcrumb', 'الإدارة')</span>
            </nav>
        </div>
    </div>

    <!-- القسم الأيسر: حالة الذكاء الاصطناعي + الإشعارات + الحساب -->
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
                    @can('students.view')
                        <a href="{{ route('dashboard.students.index', ['filter' => 'default']) }}"
                           class="block p-3.5 hover:bg-slate-50 transition">
                            <p class="font-semibold text-slate-700">مراجعة الطلاب ذوي الأسماء الافتراضية</p>
                            <p class="text-slate-400 mt-1">اضغط للانتقال إلى قائمة الوجوه الجديدة وتثبيت أسمائها الرسمية.</p>
                        </a>
                    @else
                        <div class="p-3.5 text-slate-400 text-center">
                            لا توجد تنبيهات جديدة حالياً.
                        </div>
                    @endcan
                </div>
            </div>
        </div>

        <!-- قائمة المستخدم المنسدلة -->
        <div class="relative border-r border-slate-200 pr-4" x-data="{ userMenu: false }">
            <button @click="userMenu = !userMenu" class="flex items-center gap-2.5 focus:outline-none">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 text-white font-bold flex items-center justify-center shadow-sm">
                    {{ $authInitial }}
                </div>
                <div class="hidden sm:block text-right">
                    <p class="text-sm font-bold text-slate-800 leading-none">{{ $authUser?->name ?? 'مستخدم' }}</p>
                    <p class="text-[11px] text-slate-500 mt-1">{{ $authSubTitle }}</p>
                </div>
                <i class="fa-solid fa-chevron-down text-xs text-slate-400"></i>
            </button>

            <div x-show="userMenu" x-cloak @click.away="userMenu = false"
                 class="absolute left-0 mt-3 w-56 bg-white rounded-2xl shadow-xl border border-slate-200 py-2 z-50 text-sm">

                <div class="px-4 py-2.5 border-b border-slate-100">
                    <p class="text-xs font-bold text-slate-800 truncate">{{ $authUser?->name }}</p>
                    <p class="text-[11px] text-slate-400 font-mono truncate mt-0.5">{{ $authUser?->email }}</p>
                    <span class="inline-block mt-1.5 px-2 py-0.5 text-[10px] font-bold rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $authRoleLabel }}
                    </span>
                </div>

                @if(Route::has('profile.edit'))
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50">
                        <i class="fa-regular fa-user text-slate-400 w-4 text-center"></i> الملف الشخصي
                    </a>
                @endif

                @can('users.view')
                    <a href="{{ route('dashboard.users.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-users-gear text-slate-400 w-4 text-center"></i> إدارة المستخدمين
                    </a>
                @endcan

                @can('roles.view')
                    <a href="{{ route('dashboard.roles.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-slate-700 hover:bg-slate-50">
                        <i class="fa-solid fa-user-shield text-slate-400 w-4 text-center"></i> الأدوار والصلاحيات
                    </a>
                @endcan

                <div class="border-t border-slate-100 my-1"></div>

                <form action="{{ Route::has('logout') ? route('logout') : url('/logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-rose-600 hover:bg-rose-50 font-medium text-right">
                        <i class="fa-solid fa-power-off w-4 text-center"></i> تسجيل الخروج
                    </button>
                </form>
            </div>
        </div>

    </div>
</header>