@extends('layouts.dashboard')

@section('title', 'إدارة الطلاب')
@section('page_title', 'إدارة الطلاب ومطابقة الهويات')
@section('breadcrumb', 'الطلاب المسجلين')

@section('content')
    <div class="space-y-6">

        <!-- 1. بطاقات الإحصائيات العلوية -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- إجمالي الطلاب -->
            <div
                class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-md transition">
                <div>
                    <p class="text-sm font-medium text-slate-500">إجمالي الطلاب في القاعدة</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $students->total() ?? $students->count() }}
                    </h3>
                    <span class="text-xs text-slate-400 mt-1 inline-block">مسجلين في SQLite</span>
                </div>
                <div
                    class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl shadow-inner">
                    <i class="fa-solid fa-users"></i>
                </div>
            </div>

            <!-- طلاب بأسماء افتراضية (AI) -->
            <div
                class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-md transition">
                <div>
                    <p class="text-sm font-medium text-slate-500">بانتظار تثبيت الاسم (AI)</p>
                    <h3 class="text-3xl font-extrabold text-amber-600 mt-2">{{ $stats['default'] }}</h3>
                    <span class="text-xs text-amber-600/80 mt-1 inline-block">أسماء افتراضية ملتقطة بالكاميرا</span>
                </div>
                <div
                    class="w-14 h-14 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl shadow-inner">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                </div>
            </div>

            <!-- الطلاب المثبتين رسمياً -->
            <div
                class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between hover:shadow-md transition">
                <div>
                    <p class="text-sm font-medium text-slate-500">الطلاب المعتمدين رسمياً</p>
                    <h3 class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['verified'] }}</h3>
                    <span class="text-xs text-emerald-600/80 mt-1 inline-block">مكتملي البيانات الأكاديمية</span>
                </div>
                <div
                    class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl shadow-inner">
                    <i class="fa-solid fa-user-check"></i>
                </div>
            </div>
        </div>

        <!-- 2. شريط الأدوات (التبويبات + البحث + زر الإضافة) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

                <!-- تبويبات الفلترة السريعة -->
                <div class="flex flex-wrap items-center gap-2 bg-slate-100 p-1.5 rounded-xl w-fit">
                    <a href="{{ route('dashboard.students.index') }}"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition {{ !request('filter') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        الكل ({{ $stats['total'] }})
                    </a>
                    <a href="{{ route('dashboard.students.index', ['filter' => 'default']) }}"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ request('filter') === 'default' ? 'bg-white text-amber-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        أسماء افتراضية ({{ $stats['default'] }})
                    </a>
                    <a href="{{ route('dashboard.students.index', ['filter' => 'verified']) }}"
                        class="px-4 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5 {{ request('filter') === 'verified' ? 'bg-white text-emerald-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        المعتمدين ({{ $stats['verified'] }})
                    </a>
                </div>

                <!-- نموذج البحث وزر إضافة طالب -->
                <div class="flex flex-wrap items-center gap-3">
                    <form action="{{ route('dashboard.students.index') }}" method="GET" class="flex items-center gap-2">
                        @if (request('filter'))
                            <input type="hidden" name="filter" value="{{ request('filter') }}">
                        @endif
                        <div class="relative">
                            <input type="text" name="search" value="{{ request('search') }}"
                                placeholder="ابحث بالاسم أو الرقم الجامعي..."
                                class="w-64 pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none transition">
                            <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-3 text-slate-400 text-sm"></i>
                        </div>
                        @if (request('search') || request('filter'))
                            <a href="{{ route('dashboard.students.index') }}"
                                class="p-2.5 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-sm"
                                title="إعادة ضبط">
                                <i class="fa-solid fa-rotate-left"></i>
                            </a>
                        @endif
                    </form>

                    @can('students.create')
                        <a href="{{ route('dashboard.students.create') }}"
                            class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition">
                            <i class="fa-solid fa-plus"></i>
                            <span>إضافة طالب</span>
                        </a>
                    @endcan
                </div>
            </div>
        </div>

        <!-- 3. جدول بيانات الطلاب -->
        @php
            $authUser = auth()->user();
            $canViewStudent = $authUser->can('students.view');
            $canEditStudent = $authUser->can('students.edit');
            $canDeleteStudent = $authUser->can('students.delete');
            $canViewDept = $authUser->can('departments.view');
            $canViewStage = $authUser->can('stages.view');
            $studentsColspan = ($canViewStudent || $canEditStudent || $canDeleteStudent) ? 8 : 7;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-4 px-6 font-bold">المعرف</th>
                            <th class="py-4 px-6 font-bold">اسم الطالب</th>
                            <th class="py-4 px-6 font-bold">اسم القسم</th>
                            <th class="py-4 px-6 font-bold">الرقم الجامعي</th>
                            <th class="py-4 px-6 font-bold">المرحلة / الدراسة</th>
                            <th class="py-4 px-6 font-bold">حالة الهوية</th>
                            <th class="py-4 px-6 font-bold">تاريخ التسجيل</th>
                            @if ($canViewStudent || $canEditStudent || $canDeleteStudent)
                                <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($students as $student)
                            <tr class="hover:bg-slate-50/70 transition group">
                                <td class="py-4 px-6 font-mono font-bold text-slate-500">#{{ $student->id }}</td>

                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-9 h-9 rounded-xl font-bold flex items-center justify-center text-sm {{ $student->is_default ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' }}">
                                            {{ mb_substr($student->name, 0, 1) }}
                                        </div>
                                        <div>
                                            @if ($canViewStudent)
                                                <a href="{{ route('dashboard.students.show', $student->id) }}"
                                                    title="عرض ملف الطالب"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition">
                                                    {{ $student->name }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">{{ $student->name }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div>
                                            @if ($student->department && $canViewDept)
                                                <a href="{{ route('dashboard.departments.show', $student->department->id) }}"
                                                    title="عرض تفاصيل القسم"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition">
                                                    {{ $student->department->name }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">
                                                    {{ $student->department?->name ?? 'بدون قسم محدد' }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6 font-mono text-slate-600">
                                    {{ $student->university_id ?? '— غير محدد —' }}
                                </td>

                                <td class="py-4 px-6">
                                    @if ($student->stage && $canViewStage)
                                        <a href="{{ route('dashboard.stages.show', $student->stage->id) }}"
                                            title="عرض تفاصيل المرحلة"
                                            class="text-slate-700 font-medium hover:text-indigo-600 hover:underline transition">
                                            {{ $student->stage->name }}
                                        </a>
                                    @else
                                        <span
                                            class="text-slate-700 font-medium">{{ $student->stage?->name ?? 'غير محدد' }}</span>
                                    @endif
                                    <span class="block text-xs text-slate-400">
                                        {{ $student->study_type === 'evening' ? 'دراسة مسائية' : 'دراسة صباحية' }}
                                    </span>
                                </td>

                                <td class="py-4 px-6">
                                    @if ($student->is_default)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span>
                                            اسم افتراضي (جديد)
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fa-solid fa-check text-[10px]"></i>
                                            هوية مثبتة
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-6 text-slate-500 text-xs">
                                    {{ $student->created_at ? $student->created_at->format('Y-m-d') : 'غير متوفر' }}
                                </td>

                                @if ($canViewStudent || $canEditStudent || $canDeleteStudent)
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            @if ($canEditStudent)
                                                <a href="{{ route('dashboard.students.edit', $student->id) }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white rounded-lg text-xs font-bold transition">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                    <span>{{ $student->is_default ? 'تثبيت الاسم' : 'تعديل' }}</span>
                                                </a>
                                            @endif

                                            <!-- زر عرض الملف الشامل -->
                                            @if ($canViewStudent)
                                                <a href="{{ route('dashboard.students.show', $student->id) }}"
                                                    class="p-2 text-sky-600 hover:bg-sky-50 rounded-lg transition"
                                                    title="ملف الطالب الشامل">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                            @endif

                                            @if ($canDeleteStudent)
                                                <form action="{{ route('dashboard.students.destroy', $student->id) }}" method="POST"
                                                    class="js-ajax-delete inline-block" data-item-name="{{ $student->name }}"
                                                    data-counter="#students-count" data-empty-text="لا يوجد طلاب مسجلون حالياً.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-800"
                                                        title="حذف الطالب">
                                                        <!-- أبقِ نفس أيقونة الحذف الموجودة لديك -->
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $studentsColspan }}" class="py-16 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div
                                            class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                                            <i class="fa-solid fa-user-astronaut"></i>
                                        </div>
                                        <h4 class="text-base font-bold text-slate-700">لا يوجد طلاب مسجلين حالياً</h4>
                                        <p class="text-xs text-slate-400 mt-1 mb-5">
                                            قاعدة البيانات فارغة حالياً. سيظهر الطلاب تلقائياً عند التقاطهم بواسطة كاميرا
                                            الذكاء الاصطناعي، أو يمكنك إضافتهم يدوياً.
                                        </p>
                                        @can('students.create')
                                            <a href="{{ route('dashboard.students.create') }}"
                                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl hover:bg-indigo-700 transition">
                                                <i class="fa-solid fa-plus"></i>
                                                <span>إضافة أول طالب تجريبي</span>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $students->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
