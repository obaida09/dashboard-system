@extends('layouts.dashboard')

@section('title', 'لوحة الإحصائيات الشاملة')
@section('page_title', 'مركز القيادة والإحصائيات الأكاديمية')
@section('breadcrumb', 'نظرة عامة')

@section('content')
@php
    $dashUser = auth()->user();
    $canViewLecture = $dashUser->can('lectures.view');
    $canViewDept = $dashUser->can('departments.view');
    $canViewStage = $dashUser->can('stages.view');
    $canViewSubject = $dashUser->can('subjects.view');
    $canViewStudent = $dashUser->can('students.view');
    $canEditStudent = $dashUser->can('students.edit');
@endphp
<div class="space-y-6">

    <!-- 1. الترحيب والأزرار السريعة -->
    <div class="bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-6 md:p-8 text-white shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-6">
        <div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                نظام الرؤية الحاسوبية المدمج (YuNet + ArcFace)
            </span>
            <h2 class="text-2xl font-extrabold mt-3">مرحباً بك في نظام إدارة الحضور الذكي</h2>
            <p class="text-xs text-slate-300 mt-1.5 max-w-2xl leading-relaxed">
                متابعة لحظية لقاعات المحاضرات، مطابقة البصمات الحيوية للوجوه، وإصدار تقارير الغياب والإنذارات الأكاديمية تلقائياً.
            </p>
        </div>

        @canany(['lectures.create', 'reports.view'])
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                @can('lectures.create')
                    <a href="{{ route('dashboard.lectures.create') }}"
                       class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                        <i class="fa-solid fa-circle-play"></i>
                        <span>فتح محاضرة جديدة</span>
                    </a>
                @endcan
                @can('reports.view')
                    <a href="{{ route('dashboard.reports.index') }}"
                       class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl backdrop-blur-md transition flex items-center gap-2">
                        <i class="fa-solid fa-file-contract"></i>
                        <span>تقارير الغيابات</span>
                    </a>
                @endcan
            </div>
        @endcanany
    </div>

    <!-- 2. بطاقات المؤشرات الرئيسية (KPIs) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- إجمالي الطلاب -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">إجمالي الطلاب المسجلين</p>
                <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $stats['total_students'] }}</h3>
                <div class="flex items-center gap-2 mt-2 text-[11px] font-bold">
                    <span class="text-emerald-600">{{ $stats['verified_students'] }} معتمد</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-amber-600">{{ $stats['default_students'] }} افتراضي</span>
                </div>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-user-graduate"></i>
            </div>
        </div>

        <!-- المحاضرات الجارية الآن -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">المحاضرات الجارية الآن</p>
                <h3 class="text-3xl font-extrabold text-rose-600 mt-2 flex items-center gap-2">
                    {{ $stats['running_lectures'] }}
                    @if($stats['running_lectures'] > 0)
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                    @endif
                </h3>
                <span class="text-[11px] text-slate-400 mt-2 block">في {{ $stats['classrooms_count'] }} قاعة مجهزة بالكاميرات</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-tower-broadcast"></i>
            </div>
        </div>

        <!-- بصمات الوجوه المخزنة -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">بصمات الوجوه الحيوية</p>
                <h3 class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['face_samples'] }}</h3>
                <span class="text-[11px] text-emerald-600/80 mt-2 block">متجهات رياضية (512-D)</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-face-viewfinder"></i>
            </div>
        </div>

        <!-- معدل الالتزام والحضور -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">نسبة الحضور العامة</p>
                <h3 class="text-3xl font-extrabold text-sky-600 mt-2">{{ $stats['attendance_rate'] }}%</h3>
                <span class="text-[11px] text-slate-400 mt-2 block">{{ $stats['departments_count'] }} أقسام | {{ $stats['subjects_count'] }} مادة</span>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-chart-pie"></i>
            </div>
        </div>
    </div>

    <!-- 3. تنبيه المحاضرات الجارية الآن (يظهر إذا كانت هناك محاضرة مفتوحة) -->
    @if($runningLectures->count() > 0)
        <div class="bg-rose-50/70 border border-rose-200 rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-3 h-3 rounded-full bg-rose-600 animate-ping"></span>
                    <h3 class="text-sm font-extrabold text-rose-950">جلسات البث والرصد الحي الجارية الآن</h3>
                </div>
                <span class="text-xs font-bold text-rose-600">تحديث مباشر من الكاميرات</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($runningLectures as $live)
                    <div class="bg-white p-4 rounded-xl border border-rose-200 shadow-sm flex items-center justify-between">
                        <div>
                            @if($canViewLecture)
                                <a href="{{ route('dashboard.lectures.show', $live->id) }}" title="عرض تفاصيل المحاضرة"
                                   class="font-bold text-slate-800 text-sm hover:text-indigo-600 hover:underline transition block">
                                    {{ $live->title }}
                                </a>
                            @else
                                <h4 class="font-bold text-slate-800 text-sm">{{ $live->title }}</h4>
                            @endif
                            <p class="text-xs text-slate-500 mt-1">
                                @if($live->department && $canViewDept)
                                    <a href="{{ route('dashboard.departments.show', $live->department->id) }}" title="عرض تفاصيل القسم" class="hover:text-indigo-600 hover:underline transition">{{ $live->department->name }}</a>
                                @else
                                    {{ $live->department->name ?? '' }}
                                @endif
                                @if($live->stage)
                                    (
                                    @if($canViewStage)
                                        <a href="{{ route('dashboard.stages.show', $live->stage->id) }}" title="عرض تفاصيل المرحلة" class="hover:text-indigo-600 hover:underline transition">{{ $live->stage->name }}</a>
                                    @else
                                        {{ $live->stage->name }}
                                    @endif
                                    )
                                @endif
                                — الحضور المرصود:
                                <span class="font-bold text-emerald-600">{{ $live->present_count }} / {{ $live->total_count }}</span>
                            </p>
                        </div>
                        @if($canViewLecture)
                            <a href="{{ route('dashboard.lectures.show', $live->id) }}"
                               class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl transition shrink-0">
                                دخول للجرد الحي
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- 4. شبكة الأقسام العلمية + الطلاب الجدد بانتظار التثبيت -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

        <!-- توزيع الطلاب على الأقسام العلمية -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-base font-bold text-slate-800">توزيع الطلاب حسب الأقسام العلمية</h3>
                    <p class="text-xs text-slate-500 mt-0.5">إحصائيات الأقسام الأكاديمية الفعّالة في الكلية</p>
                </div>
                @can('departments.view')
                    <a href="{{ route('dashboard.departments.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">عرض الكل</a>
                @endcan
            </div>

            <div class="p-6 space-y-5">
                @forelse($departments as $dept)
                    @php
                        $percent = $stats['total_students'] > 0
                            ? round(($dept->students_count / $stats['total_students']) * 100)
                            : 0;
                    @endphp
                    <div>
                        <div class="flex items-center justify-between text-sm mb-1.5">
                            <div class="flex items-center gap-2">
                                @if($canViewDept)
                                    <a href="{{ route('dashboard.departments.show', $dept->id) }}" title="عرض تفاصيل القسم"
                                       class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition">
                                        {{ $dept->name }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-800">{{ $dept->name }}</span>
                                @endif
                                <span class="text-xs font-mono px-2 py-0.5 bg-slate-100 text-slate-600 rounded">{{ $dept->code }}</span>
                            </div>
                            @if($canViewStudent)
                                <a href="{{ route('dashboard.students.index', ['department_id' => $dept->id]) }}" title="عرض طلاب القسم"
                                   class="text-xs font-bold text-indigo-600 hover:underline transition">
                                    {{ $dept->students_count }} طالب ({{ $percent }}%)
                                </a>
                            @else
                                <span class="text-xs font-bold text-indigo-600">{{ $dept->students_count }} طالب ({{ $percent }}%)</span>
                            @endif
                        </div>
                        <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-600 rounded-full" style="width: {{ max($percent, 4) }}%"></div>
                        </div>
                    </div>
                @empty
                    <p class="text-center text-slate-400 text-xs py-6">لا توجد أقسام علمية مسجلة حالياً.</p>
                @endforelse
            </div>
        </div>

        <!-- صندوق الوجوه الجديدة الملتقطة بالكاميرا (بانتظار تسمية المقرر) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-slate-800">وجوه جديدة بانتظار التثبيت</h3>
                        <p class="text-xs text-slate-500 mt-0.5">التقطتها الكاميرا بأسماء افتراضية</p>
                    </div>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">{{ $stats['default_students'] }}</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($pendingStudents as $st)
                        <div class="p-4 flex items-center justify-between hover:bg-slate-50 transition">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 font-bold flex items-center justify-center text-xs">
                                    AI
                                </div>
                                <div>
                                    @if($canViewStudent)
                                        <a href="{{ route('dashboard.students.show', $st->id) }}" title="عرض ملف الطالب"
                                           class="text-sm font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                            {{ $st->name }}
                                        </a>
                                    @else
                                        <p class="text-sm font-bold text-slate-800">{{ $st->name }}</p>
                                    @endif
                                    <span class="text-[11px] text-slate-400">{{ $st->face_samples_count }} بصمة ملتقطة</span>
                                </div>
                            </div>
                            @if($canEditStudent)
                                <a href="{{ route('dashboard.students.edit', $st->id) }}"
                                   class="px-3 py-1.5 bg-amber-50 hover:bg-amber-500 text-amber-700 hover:text-white rounded-lg text-xs font-bold transition">
                                    تسمية وتثبيت
                                </a>
                            @endif
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400 text-xs">
                            <i class="fa-solid fa-circle-check text-emerald-500 text-2xl mb-2 block"></i>
                            جميع الطلاب المسجلين تم تثبيت هوياتهم الرسمية!
                        </div>
                    @endforelse
                </div>
            </div>

            @can('students.view')
                <div class="p-4 bg-slate-50 border-t border-slate-100 text-center">
                    <a href="{{ route('dashboard.students.index', ['filter' => 'default']) }}" class="text-xs font-bold text-indigo-600 hover:underline">
                        مراجعة كافة الأسماء الافتراضية &larr;
                    </a>
                </div>
            @endcan
        </div>

    </div>

    <!-- 5. جدول أحدث المحاضرات المسجلة -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-800">أحدث جلسات المحاضرات</h3>
                <p class="text-xs text-slate-500 mt-0.5">ملخص الحضور والغياب لآخر المحاضرات المفتوحة</p>
            </div>
            @can('lectures.view')
                <a href="{{ route('dashboard.lectures.index') }}" class="text-xs font-bold text-indigo-600 hover:underline">سجل المحاضرات الكامل</a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            @php $recentLecturesColspan = auth()->user()->can('lectures.view') ? 5 : 4; @endphp
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-3.5 px-6 font-bold">المحاضرة / المادة</th>
                        <th class="py-3.5 px-6 font-bold">القسم والمرحلة</th>
                        <th class="py-3.5 px-6 font-bold">الحضور / الغياب</th>
                        <th class="py-3.5 px-6 font-bold">الحالة</th>
                        @can('lectures.view')
                            <th class="py-3.5 px-6 font-bold text-center">إجراء</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($recentLectures as $lec)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-6">
                                @if($canViewLecture)
                                    <a href="{{ route('dashboard.lectures.show', $lec->id) }}" title="عرض تفاصيل المحاضرة"
                                       class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                        {{ $lec->title }}
                                    </a>
                                @else
                                    <p class="font-bold text-slate-800">{{ $lec->title }}</p>
                                @endif
                                @if($lec->subject && $canViewSubject)
                                    <a href="{{ route('dashboard.subjects.show', $lec->subject->id) }}" title="عرض تفاصيل المادة"
                                       class="text-xs text-slate-400 hover:text-indigo-600 hover:underline transition">
                                        {{ $lec->subject->name }}
                                    </a>
                                @else
                                    <span class="text-xs text-slate-400">{{ $lec->subject->name ?? '—' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-xs">
                                @if($lec->department && $canViewDept)
                                    <a href="{{ route('dashboard.departments.show', $lec->department->id) }}" title="عرض تفاصيل القسم"
                                       class="font-bold text-slate-700 block hover:text-indigo-600 hover:underline transition">
                                        {{ $lec->department->name }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-700 block">{{ $lec->department->name ?? '—' }}</span>
                                @endif
                                @if($lec->stage && $canViewStage)
                                    <a href="{{ route('dashboard.stages.show', $lec->stage->id) }}" title="عرض تفاصيل المرحلة"
                                       class="text-indigo-600 hover:underline transition inline-block">
                                        {{ $lec->stage->name }}
                                    </a>
                                @else
                                    <span class="text-indigo-600">{{ $lec->stage->name ?? '—' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-xs font-bold">
                                <span class="text-emerald-600">حاضر: {{ $lec->present_count }}</span>
                                <span class="text-slate-300 mx-1">|</span>
                                <span class="text-rose-600">غائب: {{ $lec->absent_count }}</span>
                            </td>
                            <td class="py-3.5 px-6">
                                @if($lec->status === 'running')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 text-rose-700">جارية الآن</span>
                                @elseif($lec->status === 'completed')
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-600">منتهية</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">مجدولة</span>
                                @endif
                            </td>
                            @can('lectures.view')
                                <td class="py-3.5 px-6 text-center">
                                    <a href="{{ route('dashboard.lectures.show', $lec->id) }}" class="px-3 py-1.5 bg-indigo-50 text-indigo-600 rounded-lg text-xs font-bold hover:bg-indigo-600 hover:text-white transition">
                                        استعراض الكشف
                                    </a>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $recentLecturesColspan }}" class="py-10 text-center text-slate-400 text-xs">لا توجد محاضرات مسجلة حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection