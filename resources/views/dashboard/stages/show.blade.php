@extends('layouts.dashboard')

@section('title', $stage->name)
@section('page_title', 'تفاصيل المرحلة الدراسية وقائمة الطلاب')
@section('breadcrumb', $stage->name)

@section('content')
<div class="space-y-6">

    <!-- بطاقة تفاصيل المرحلة -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 bg-gradient-to-l from-purple-950 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center justify-center text-2xl font-extrabold text-purple-300 shrink-0">
                    L{{ $stage->level }}
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-xl md:text-2xl font-extrabold">{{ $stage->name }}</h2>
                        @if($stage->group_name)
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-purple-500/20 text-purple-200 border border-purple-400/30">
                                {{ $stage->group_name }}
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 mt-1.5">
                        @php
                            $stgShowUser = auth()->user();
                            $canViewDept = $stgShowUser->can('departments.view');
                            $canViewStudent = $stgShowUser->can('students.view');
                            $canEditStudent = $stgShowUser->can('students.edit');
                            $stageStudentsColspan = $canEditStudent ? 6 : 5;
                        @endphp
                        القسم العلمي:
                        @if($stage->department && $canViewDept)
                            <a href="{{ route('dashboard.departments.show', $stage->department->id) }}"
                               title="عرض تفاصيل القسم"
                               class="font-bold text-white hover:text-indigo-300 hover:underline transition">
                                {{ $stage->department->name }}
                            </a>
                        @else
                            <span class="font-bold text-white">{{ $stage->department?->name ?? 'عام (لجميع الأقسام)' }}</span>
                        @endif
                        — السنة الدراسية: <span class="font-mono text-indigo-300">{{ $stage->academic_year ?? 'غير محدد' }}</span>
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @can('stages.manage')
                    <a href="{{ route('dashboard.stages.edit', $stage->id) }}"
                       class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square"></i> تعديل
                    </a>
                @endcan
                <a href="{{ route('dashboard.stages.index') }}"
                   class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right"></i> عودة
                </a>
            </div>
        </div>

        <div class="grid grid-cols-3 divide-x divide-x-reverse divide-slate-100 bg-slate-50/60 text-center">
            <div class="p-4">
                <span class="block text-xs text-slate-400">إجمالي طلاب المرحلة</span>
                <span class="font-extrabold text-indigo-600 text-lg mt-0.5 block">{{ $stage['total'] }}</span>
            </div>
            <div class="p-4">
                <span class="block text-xs text-slate-400">هويات مثبتة</span>
                <span class="font-extrabold text-emerald-600 text-lg mt-0.5 block">{{ $stage['verified'] }}</span>
            </div>
            <div class="p-4">
                <span class="block text-xs text-slate-400">أسماء افتراضية (AI)</span>
                <span class="font-extrabold text-amber-600 text-lg mt-0.5 block">{{ $stage['default'] }}</span>
            </div>
        </div>
    </div>

    <!-- جدول طلاب هذه المرحلة -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h3 class="text-base font-bold text-slate-800">الطلاب المسجلون في {{ $stage->name }}</h3>

            <form action="{{ route('dashboard.stages.show', $stage->id) }}" method="GET" class="flex items-center gap-2">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="ابحث عن طالب في المرحلة..."
                       class="w-56 px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-3.5 px-6 font-bold">#</th>
                        <th class="py-3.5 px-6 font-bold">اسم الطالب</th>
                        <th class="py-3.5 px-6 font-bold">القسم</th>
                        <th class="py-3.5 px-6 font-bold">الرقم الجامعي</th>
                        <th class="py-3.5 px-6 font-bold">نوع الدراسة</th>
                        @if($canEditStudent)
                            <th class="py-3.5 px-6 font-bold text-center">إجراء</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($stage->students as $student)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-6 font-mono text-slate-500">#{{ $student->id }}</td>
                            <td class="py-3.5 px-6 font-bold text-slate-800">
                                @if($canViewStudent)
                                    <a href="{{ route('dashboard.students.show', $student->id) }}"
                                       title="عرض ملف الطالب"
                                       class="hover:text-indigo-600 hover:underline transition">
                                        {{ $student->name }}
                                    </a>
                                @else
                                    <span>{{ $student->name }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 text-slate-600 text-xs">
                                @if($student->department && $canViewDept)
                                    <a href="{{ route('dashboard.departments.show', $student->department->id) }}"
                                       title="عرض تفاصيل القسم"
                                       class="hover:text-indigo-600 hover:underline transition">
                                        {{ $student->department->name }}
                                    </a>
                                @else
                                    <span>{{ $student->department?->name ?? '—' }}</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-6 font-mono text-xs text-slate-600">{{ $student->university_id ?: '—' }}</td>
                            <td class="py-3.5 px-6 text-xs">{{ $student->study_type === 'evening' ? 'مسائي' : 'صباحي' }}</td>
                            @if($canEditStudent)
                                <td class="py-3.5 px-6 text-center">
                                    <a href="{{ route('dashboard.students.edit', $student->id) }}" class="px-3 py-1 bg-indigo-50 text-indigo-600 rounded-lg text-xs font-bold hover:bg-indigo-600 hover:text-white transition">تعديل</a>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $stageStudentsColspan }}" class="py-12 text-center text-slate-400">لا يوجد طلاب مسجلين في هذه المرحلة حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection