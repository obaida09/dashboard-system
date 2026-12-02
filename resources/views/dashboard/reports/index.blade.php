@extends('layouts.dashboard')

@section('title', 'تقارير الغيابات والإنذارات')
@section('page_title', 'تقارير الغيابات ونظام الإنذارات الأكاديمية الآلي')
@section('breadcrumb', 'تقارير الغيابات')

@section('content')
<div class="space-y-6">

    <!-- 1. بطاقات ملخص الحضور والغياب -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">إجمالي حالات الغياب المسجلة</p>
                <h3 class="text-2xl font-extrabold text-rose-600 mt-1">{{ $reportStats['total_absences'] }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">إجمالي حالات التأخير</p>
                <h3 class="text-2xl font-extrabold text-amber-600 mt-1">{{ $reportStats['total_lates'] }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-user-clock"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">إجمالي حالات الحضور التام</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $reportStats['total_presents'] }}</h3>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>
    </div>

    <!-- 2. شريط الفلاتر المتقدمة والطباعة -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">

            <!-- تبويبات مستوى الإنذار السريعة -->
            <div class="flex flex-wrap items-center gap-2 bg-slate-100 p-1.5 rounded-xl w-fit">
                <a href="{{ route('dashboard.reports.index') }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ !request('warning_level') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    جميع الغيابات
                </a>
                <a href="{{ route('dashboard.reports.index', ['warning_level' => 'initial']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('warning_level') === 'initial' ? 'bg-amber-500 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    إنذار أولي (غيابان)
                </a>
                <a href="{{ route('dashboard.reports.index', ['warning_level' => 'final']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('warning_level') === 'final' ? 'bg-orange-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    إنذار نهائي (3 غيابات)
                </a>
                <a href="{{ route('dashboard.reports.index', ['warning_level' => 'debarred']) }}"
                   class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('warning_level') === 'debarred' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                    حرمان / فصل (4 فأكثر)
                </a>
            </div>

            <!-- زر طباعة التقرير الرسمي -->
            @can('reports.export')
                <button onclick="window.print()"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl transition shrink-0">
                    <i class="fa-solid fa-print"></i>
                    <span>طباعة كشف الإنذارات</span>
                </button>
            @endcan
        </div>

        <!-- فلاتر القسم والمرحلة والمادة -->
        <form action="{{ route('dashboard.reports.index') }}" method="GET" class="pt-3 border-t border-slate-100 flex flex-wrap items-center gap-3">
            @if(request('warning_level'))
                <input type="hidden" name="warning_level" value="{{ request('warning_level') }}">
            @endif

            <select name="department_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                <option value="">جميع الأقسام</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                @endforeach
            </select>

            <select name="stage_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                <option value="">جميع المراحل</option>
                @foreach($stages as $stg)
                    <option value="{{ $stg->id }}" {{ request('stage_id') == $stg->id ? 'selected' : '' }}>{{ $stg->name }}</option>
                @endforeach
            </select>

            <select name="subject_id" onchange="this.form.submit()" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                <option value="">جميع المواد الدراسية</option>
                @foreach($subjects as $subj)
                    <option value="{{ $subj->id }}" {{ request('subject_id') == $subj->id ? 'selected' : '' }}>{{ $subj->name }}</option>
                @endforeach
            </select>

            <div class="relative flex-1 min-w-[200px]">
                <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث باسم الطالب أو الرقم الجامعي..."
                       class="w-full pl-4 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none">
                <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-slate-400 text-xs"></i>
            </div>

            @if(request()->anyFilled(['department_id', 'stage_id', 'subject_id', 'search', 'warning_level']))
                <a href="{{ route('dashboard.reports.index') }}" class="px-3 py-2 bg-slate-100 text-slate-600 hover:text-rose-600 rounded-xl text-xs font-bold">
                    إعادة ضبط
                </a>
            @endif
        </form>
    </div>

    <!-- 3. جدول الإنذارات والغيابات التفصيلي -->
    @php
        $repUser = auth()->user();
        $canViewStudent = $repUser->can('students.view');
        $canViewSubject = $repUser->can('subjects.view');
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-4 px-6 font-bold">اسم الطالب والرقم الجامعي</th>
                        <th class="py-4 px-6 font-bold">القسم والمرحلة</th>
                        <th class="py-4 px-6 font-bold">المادة الدراسية</th>
                        <th class="py-4 px-6 font-bold text-center">إجمالي المحاضرات</th>
                        <th class="py-4 px-6 font-bold text-center">مرات الحضور</th>
                        <th class="py-4 px-6 font-bold text-center">مرات الغياب</th>
                        <th class="py-4 px-6 font-bold text-center">العقوبة / حالة الإنذار</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($records as $rec)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6">
                                @if($canViewStudent)
                                    <a href="{{ route('dashboard.students.show', $rec->student_id) }}"
                                       title="عرض ملف الطالب"
                                       class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                        {{ $rec->student_name }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-800 block">{{ $rec->student_name }}</span>
                                @endif
                                <span class="text-xs font-mono text-slate-400">{{ $rec->university_id ?: 'بدون رقم جامعي' }}</span>
                            </td>

                            <td class="py-4 px-6 text-xs">
                                <span class="font-bold text-slate-700 block">{{ $rec->department_name ?: '—' }}</span>
                                <span class="text-indigo-600 font-semibold">{{ $rec->stage_name ?: '—' }}</span>
                            </td>

                            <td class="py-4 px-6">
                                @if($rec->subject_id && $canViewSubject)
                                    <a href="{{ route('dashboard.subjects.show', $rec->subject_id) }}"
                                       title="عرض تفاصيل المادة"
                                       class="font-bold text-slate-800 text-xs block hover:text-indigo-600 hover:underline transition">
                                        {{ $rec->subject_name }}
                                    </a>
                                @else
                                    <span class="font-bold text-slate-800 text-xs block">{{ $rec->subject_name }}</span>
                                @endif
                                <span class="text-[11px] font-mono text-slate-400">{{ $rec->subject_code }}</span>
                            </td>

                            <td class="py-4 px-6 text-center font-mono font-bold text-slate-600">
                                {{ $rec->total_lectures }}
                            </td>

                            <td class="py-4 px-6 text-center">
                                <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold text-xs">
                                    {{ $rec->present_count }}
                                </span>
                            </td>

                            <td class="py-4 px-6 text-center">
                                <span class="px-3 py-1 rounded-lg bg-rose-50 text-rose-700 font-extrabold text-sm">
                                    {{ $rec->absent_count }}
                                </span>
                            </td>

                            <td class="py-4 px-6 text-center">
                                @if($rec->absent_count >= 4)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-600 text-white shadow-sm">
                                        <i class="fa-solid fa-ban"></i> حرمان من المادة (فصل)
                                    </span>
                                @elseif($rec->absent_count == 3)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-orange-100 text-orange-800 border border-orange-300">
                                        <i class="fa-solid fa-triangle-exclamation"></i> إنذار نهائي
                                    </span>
                                @elseif($rec->absent_count == 2)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                        <i class="fa-solid fa-circle-exclamation"></i> إنذار أولي
                                    </span>
                                @elseif($rec->absent_count == 1)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                        تنبيه غياب (1)
                                    </span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">
                                        ملتزم
                                    </span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-16 text-center text-slate-400">
                                <i class="fa-solid fa-clipboard-check text-3xl text-emerald-500 mb-2 block"></i>
                                <p class="font-bold text-slate-700 text-sm">لا توجد حالات غياب أو إنذارات مسجلة مطابقة للبحث</p>
                                <p class="text-xs text-slate-400 mt-1">تظهر الغيابات تلقائياً بعد فتح المحاضرات ورصد الحضور.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($records->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $records->links() }}
            </div>
        @endif
    </div>

</div>
@endsection