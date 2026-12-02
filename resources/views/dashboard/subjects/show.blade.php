@extends('layouts.dashboard')

@section('title', $subject->name)
@section('page_title', 'بطاقة المادة الدراسية وكشف الطلاب')
@section('breadcrumb', $subject->name)

@section('content')
<div class="space-y-6">

    <!-- بطاقة المادة الرئيسية -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 md:p-8 bg-gradient-to-l from-pink-950 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center justify-center text-2xl text-pink-300 shrink-0">
                    <i class="fa-solid fa-book-open"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-xl md:text-2xl font-extrabold">{{ $subject->name }}</h2>
                        @if($subject->code)
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-pink-500/20 text-pink-200 border border-pink-400/30">
                                {{ $subject->code }}
                            </span>
                        @endif
                    </div>
                    @php
                        $subjShowUser = auth()->user();
                        $canViewDept = $subjShowUser->can('departments.view');
                        $canViewStage = $subjShowUser->can('stages.view');
                        $canViewStudent = $subjShowUser->can('students.view');
                    @endphp
                    <p class="text-xs text-slate-300 mt-1.5">
                        أستاذ المادة: <span class="font-bold text-white">{{ $subject->teachers->first()?->name ?? 'غير محدد' }}</span>
                        — القسم:
                        @if($subject->department && $canViewDept)
                            <a href="{{ route('dashboard.departments.show', $subject->department->id) }}"
                               title="عرض تفاصيل القسم"
                               class="font-bold text-indigo-300 hover:text-white hover:underline transition">
                                {{ $subject->department->name }}
                            </a>
                        @else
                            <span class="font-bold text-indigo-300">{{ $subject->department?->name ?? '—' }}</span>
                        @endif
                        (
                        @if($subject->stage && $canViewStage)
                            <a href="{{ route('dashboard.stages.show', $subject->stage->id) }}"
                               title="عرض تفاصيل المرحلة"
                               class="hover:text-white hover:underline transition">
                                {{ $subject->stage->name }}
                            </a>
                        @else
                            <span>{{ $subject->stage?->name ?? '—' }}</span>
                        @endif
                        )
                    </p>
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @can('subjects.manage')
                    <a href="{{ route('dashboard.subjects.edit', $subject->id) }}"
                       class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square"></i> تعديل المادة
                    </a>
                @endcan
                <a href="{{ route('dashboard.subjects.index') }}"
                   class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right"></i> عودة
                </a>
            </div>
        </div>

        <div class="grid grid-cols-3 divide-x divide-x-reverse divide-slate-100 bg-slate-50/60 text-center text-sm">
            <div class="p-4">
                <span class="block text-xs text-slate-400">الفصل الدراسي</span>
                <span class="font-bold text-slate-800 mt-1 block">
                    {{ $subject->semester === 'first' ? 'الكورس الأول' : ($subject->semester === 'second' ? 'الكورس الثاني' : 'سنوي') }}
                </span>
            </div>
            <div class="p-4">
                <span class="block text-xs text-slate-400">عدد الوحدات</span>
                <span class="font-extrabold text-indigo-600 text-lg mt-0.5 block">{{ $subject->units }}</span>
            </div>
            <div class="p-4">
                <span class="block text-xs text-slate-400">الطلاب المشمولون بالمادة</span>
                <span class="font-extrabold text-emerald-600 text-lg mt-0.5 block">{{ $students->count() }} طالب</span>
            </div>
        </div>
    </div>

    <!-- كشف الطلاب المشمولين بهذه المادة (نفس القسم والمرحلة) -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">كشف طلاب المادة ({{ $subject->stage->name ?? '' }})</h3>
                <p class="text-xs text-slate-500 mt-0.5">هؤلاء الطلاب مسجلون تلقائياً في قوائم حضور هذه المادة</p>
            </div>

            <form action="{{ route('dashboard.subjects.show', $subject->id) }}" method="GET">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="ابحث في كشف الطلاب..."
                       class="w-56 px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-3.5 px-6 font-bold">#</th>
                        <th class="py-3.5 px-6 font-bold">اسم الطالب</th>
                        <th class="py-3.5 px-6 font-bold">الرقم الجامعي</th>
                        <th class="py-3.5 px-6 font-bold">نوع الدراسة</th>
                        <th class="py-3.5 px-6 font-bold">حالة الهوية</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($students as $student)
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
                            <td class="py-3.5 px-6 font-mono text-xs text-slate-600">{{ $student->university_id ?: '—' }}</td>
                            <td class="py-3.5 px-6 text-xs">{{ $student->study_type === 'evening' ? 'مسائي' : 'صباحي' }}</td>
                            <td class="py-3.5 px-6">
                                @if($student->is_default)
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700">اسم افتراضي</span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700">معتمد</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-slate-400">لا يوجد طلاب مسجلين في قسم ومرحلة هذه المادة حتى الآن.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection