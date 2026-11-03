<!-- خلفية معتمة للموبايل عند فتح القائمة -->
<div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
    class="fixed inset-0 z-20 bg-slate-900/60 backdrop-blur-sm transition-opacity lg:hidden"></div>

<!-- القائمة الجانبية -->
<aside :class="sidebarOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
    class="fixed inset-y-0 right-0 z-30 w-72 bg-slate-900 text-slate-300 transition-transform duration-300 ease-in-out lg:static lg:inset-0 flex flex-col shrink-0 border-l border-slate-800">

    <!-- هوية وشعار النظام -->
    <div class="flex items-center justify-between h-20 px-6 bg-slate-950/50 border-b border-slate-800">
        <a href="{{ url('/dashboard/students') }}" class="flex items-center gap-3">
            <div
                class="w-11 h-11 rounded-xl bg-gradient-to-tr from-indigo-600 to-violet-500 flex items-center justify-center text-white shadow-lg shadow-indigo-500/30">
                <i class="fa-solid fa-microchip text-xl"></i>
            </div>
            <div>
                <span class="text-white font-extrabold text-lg tracking-wide block leading-none">Smart Campus</span>
                <span class="text-[11px] text-indigo-400 font-medium">نظام الحضور بالذكاء الاصطناعي</span>
            </div>
        </a>
        <!-- زر إغلاق للموبايل -->
        <button @click="sidebarOpen = false" class="text-slate-400 hover:text-white lg:hidden">
            <i class="fa-solid fa-xmark text-xl"></i>
        </button>
    </div>

    <!-- روابط وأقسام السلايد بار -->
    <div class="flex-1 overflow-y-auto sidebar-scroll py-5 px-4 space-y-6">

        <!-- القسم 1: المركز الرئيسي -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">المركز الرئيسي</p>
            <ul class="space-y-1">
                <li>
                    <a href="{{ route('dashboard.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.index') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i class="fa-solid fa-chart-line w-5 text-center"></i>
                        <span>لوحة الإحصائيات</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- القسم 2: الذكاء الاصطناعي والطلاب -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">الذكاء الاصطناعي والطلاب
            </p>
            <ul class="space-y-1" x-data="{ openStudents: {{ request()->routeIs('dashboard.students.*') ? 'true' : 'false' }} }">
                <!-- قائمة الطلاب المنسدلة -->
                <li>
                    <button @click="openStudents = !openStudents"
                        class="w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.students.*') ? 'bg-slate-800 text-white' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i class="fa-solid fa-user-graduate w-5 text-center text-indigo-400"></i>
                            <span>إدارة الطلاب</span>
                        </div>
                        <i class="fa-solid fa-chevron-down text-xs transition-transform duration-200"
                            :class="openStudents ? 'rotate-180' : ''"></i>
                    </button>
                    <ul x-show="openStudents" x-cloak
                        class="mt-1 mr-6 pr-3 border-r border-slate-700 space-y-1 text-xs">
                        <li>
                            <a href="{{ route('dashboard.students.index') }}"
                                class="block py-2 px-3 rounded-lg transition {{ request()->routeIs('dashboard.students.index') && !request('filter') ? 'text-indigo-400 font-bold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">
                                جميع الطلاب المسجلين
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('dashboard.students.index', ['filter' => 'default']) }}"
                                class="flex items-center justify-between py-2 px-3 rounded-lg transition {{ request('filter') == 'default' ? 'text-amber-400 font-bold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">
                                <span>الأسماء الافتراضية (الجدد)</span>
                                <span
                                    class="px-1.5 py-0.5 text-[10px] bg-amber-500/20 text-amber-400 rounded-md">AI</span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('dashboard.students.create') }}"
                                class="block py-2 px-3 rounded-lg transition {{ request()->routeIs('dashboard.students.create') ? 'text-indigo-400 font-bold bg-slate-800/50' : 'text-slate-400 hover:text-white' }}">
                                إضافة طالب يدوياً
                            </a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="{{ route('dashboard.face-samples.index') }}"
                        class="flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.face-samples.*') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i
                                class="fa-solid fa-face-viewfinder w-5 text-center {{ request()->routeIs('dashboard.face-samples.*') ? 'text-white' : 'text-emerald-400' }}"></i>
                            <span>بصمات الوجوه (Samples)</span>
                        </div>
                    </a>
                </li>
            </ul>
        </div>

        <!-- القسم 3: الإدارة الأكاديمية -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">الهيكل الأكاديمي</p>
            <ul class="space-y-1">
                <li>
                    <a href="{{ route('dashboard.departments.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.departments.*') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i
                            class="fa-solid fa-building-columns w-5 text-center {{ request()->routeIs('dashboard.departments.*') ? 'text-white' : 'text-sky-400' }}"></i>
                        <span>الأقسام العلمية</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard.stages.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.stages.*') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i
                            class="fa-solid fa-layer-group w-5 text-center {{ request()->routeIs('dashboard.stages.*') ? 'text-white' : 'text-purple-400' }}"></i>
                        <span>المراحل والشعب الدراسية</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard.subjects.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.subjects.*') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i
                            class="fa-solid fa-book-open w-5 text-center {{ request()->routeIs('dashboard.subjects.*') ? 'text-white' : 'text-pink-400' }}"></i>
                        <span>المواد الدراسية</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- القسم 4: الحضور والتقارير -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">المتابعة والتقارير</p>
            <ul class="space-y-1">
                <li>
                    <a href="{{ route('dashboard.lectures.index') }}"
                        class="flex items-center justify-between px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.lectures.*') ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-600/25' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <div class="flex items-center gap-3">
                            <i
                                class="fa-solid fa-video w-5 text-center {{ request()->routeIs('dashboard.lectures.*') ? 'text-white' : 'text-rose-400' }}"></i>
                            <span>المحاضرات والحضور الحي</span>
                        </div>
                        <span class="w-2 h-2 rounded-full bg-rose-500 animate-ping"></span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard.classrooms.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.classrooms.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i class="fa-solid fa-school w-5 text-center text-teal-400"></i>
                        <span>القاعات وكاميرات البث</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('dashboard.reports.index') }}"
                         class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm transition {{ request()->routeIs('dashboard.reports.*') ? 'bg-indigo-600 text-white' : 'hover:bg-slate-800/70 hover:text-white' }}">
                        <i class="fa-solid fa-file-export w-5 text-center text-teal-400"></i>
                        <span>تقارير الغيابات</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- القسم 5: الإعدادات والصلاحيات -->
        <div>
            <p class="px-3 text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-2">النظام</p>
            <ul class="space-y-1">
                <li>
                    <a href="#"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm hover:bg-slate-800/70 hover:text-white transition">
                        <i class="fa-solid fa-user-shield w-5 text-center text-amber-400"></i>
                        <span>المستخدمين والصلاحيات</span>
                    </a>
                </li>
                <li>
                    <a href="#"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium text-sm hover:bg-slate-800/70 hover:text-white transition">
                        <i class="fa-solid fa-sliders w-5 text-center text-slate-400"></i>
                        <span>إعدادات الكاميرا والربط</span>
                    </a>
                </li>
            </ul>
        </div>

    </div>

    <!-- بطاقة المستخدم السفلية في السلايد بار -->
    <div class="p-4 bg-slate-950/60 border-t border-slate-800">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 rounded-xl bg-indigo-600/20 border border-indigo-500/30 flex items-center justify-center text-indigo-400 font-bold">
                    م
                </div>
                <div>
                    <h4 class="text-sm font-bold text-white leading-tight">مقرر القسم</h4>
                    <span class="text-[11px] text-emerald-400 flex items-center gap-1 mt-0.5">
                        <i class="fa-solid fa-circle text-[6px]"></i> متصل الآن
                    </span>
                </div>
            </div>
            <a href="#" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition"
                title="تسجيل الخروج">
                <i class="fa-solid fa-right-from-bracket"></i>
            </a>
        </div>
    </div>
</aside>
