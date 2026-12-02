@extends('layouts.dashboard')

@section('title', 'إدارة المحاضرات والحضور')
@section('page_title', 'سجل المحاضرات وجلسات الحضور الحي')
@section('breadcrumb', 'المحاضرات')

@section('content')

    <div class="space-y-6">

        <!-- بطاقات الإحصائيات -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">إجمالي المحاضرات</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-video"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">المحاضرات الجارية الآن</p>
                    <h3 class="text-2xl font-extrabold text-rose-600 mt-1 flex items-center gap-2">
                        {{ $stats['running'] }}
                        @if ($stats['running'] > 0)
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                        @endif
                    </h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-tower-broadcast"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">محاضرات اليوم</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['today'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">المحاضرات المنتهية</p>
                    <h3 class="text-2xl font-extrabold text-slate-600 mt-1">{{ $stats['completed'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>
        </div>

        <!-- شريط الأدوات والفلترة -->
        <div
            class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form action="{{ route('dashboard.lectures.index') }}" method="GET"
                class="flex flex-wrap items-center gap-2.5 flex-1">
                <select name="status" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                    <option value="">جميع الحالات</option>
                    <option value="running" {{ request('status') == 'running' ? 'selected' : '' }}>جارية الآن</option>
                    <option value="scheduled" {{ request('status') == 'scheduled' ? 'selected' : '' }}>مجدولة</option>
                    <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>منتهية</option>
                </select>

                <select name="department_id" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                    <option value="">جميع الأقسام</option>
                    @foreach ($departments as $dept)
                        <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}</option>
                    @endforeach
                </select>

                <select name="stage_id" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                    <option value="">جميع المراحل</option>
                    @foreach ($stages as $stg)
                        <option value="{{ $stg->id }}" {{ request('stage_id') == $stg->id ? 'selected' : '' }}>
                            {{ $stg->name }}</option>
                    @endforeach
                </select>

                @if (request()->anyFilled(['status', 'department_id', 'stage_id']))
                    <a href="{{ route('dashboard.lectures.index') }}"
                        class="p-2 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-xs">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>

            @can('lectures.create')
                <a href="{{ route('dashboard.lectures.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition shrink-0">
                    <i class="fa-solid fa-plus"></i>
                    <span>فتح أو جدولة محاضرة جديدة</span>
                </a>
            @endcan
        </div>

        <!-- جدول المحاضرات -->
        @php
            $authUser = auth()->user();
            $canViewLecture = $authUser->can('lectures.view');
            $canDeleteLecture = $authUser->can('lectures.delete');
            $canViewSubject = $authUser->can('subjects.view');
            $canViewDept = $authUser->can('departments.view');
            $canViewStage = $authUser->can('stages.view');
            $canViewClassroom = $authUser->can('classrooms.view');
            $lecturesColspan = ($canViewLecture || $canDeleteLecture) ? 6 : 5;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-4 px-6 font-bold">المادة والقاعة</th>
                            <th class="py-4 px-6 font-bold">التدريسي</th>
                            <th class="py-4 px-6 font-bold">القسم والمرحلة</th>
                            <th class="py-4 px-6 font-bold">إحصائيات الحضور</th>
                            <th class="py-4 px-6 font-bold">حالة المحاضرة</th>
                            @if ($canViewLecture || $canDeleteLecture)
                                <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($lectures as $lecture)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 font-bold flex items-center justify-center">
                                            <i class="fa-solid fa-chalkboard"></i>
                                        </div>
                                        <div>
                                            @if ($canViewLecture)
                                                <a href="{{ route('dashboard.lectures.show', $lecture->id) }}"
                                                    title="عرض تفاصيل المحاضرة"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                                    {{ $lecture->title }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">{{ $lecture->title }}</p>
                                            @endif
                                            <span class="text-xs text-slate-400">
                                                المادة:
                                                @if ($lecture->subject && $canViewSubject)
                                                    <a href="{{ route('dashboard.subjects.show', $lecture->subject->id) }}"
                                                        title="عرض تفاصيل المادة"
                                                        class="text-slate-600 font-semibold hover:text-indigo-600 hover:underline transition">
                                                        {{ $lecture->subject->name }}
                                                    </a>
                                                @else
                                                    <span>{{ $lecture->subject?->name ?? '—' }}</span>
                                                @endif
                                                | القاعة:
                                                @if ($lecture->classroom_id && $lecture->classroom && $canViewClassroom)
                                                    <a href="{{ route('dashboard.classrooms.index', ['search' => $lecture->classroom->name]) }}"
                                                        title="عرض القاعة في قائمة القاعات"
                                                        class="text-slate-600 font-semibold hover:text-indigo-600 hover:underline transition">
                                                        {{ $lecture->classroom->name }}
                                                    </a>
                                                @else
                                                    <span>{{ $lecture->classroom?->name ?? '—' }}</span>
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6 font-medium text-slate-700">
                                    {{ $lecture->teacher_name ?: '— غير محدد —' }}
                                </td>

                                <td class="py-4 px-6">
                                    @if ($lecture->department && $canViewDept)
                                        <a href="{{ route('dashboard.departments.show', $lecture->department->id) }}"
                                            title="عرض تفاصيل القسم"
                                            class="font-bold text-slate-700 block text-xs hover:text-indigo-600 hover:underline transition">
                                            {{ $lecture->department->name }}
                                        </a>
                                    @else
                                        <span
                                            class="font-bold text-slate-700 block text-xs">{{ $lecture->department?->name ?? '—' }}</span>
                                    @endif
                                    @if ($lecture->stage && $canViewStage)
                                        <a href="{{ route('dashboard.stages.show', $lecture->stage->id) }}"
                                            title="عرض تفاصيل المرحلة"
                                            class="text-xs text-indigo-600 font-semibold hover:underline transition inline-block">
                                            {{ $lecture->stage->name }}
                                        </a>
                                    @else
                                        <span
                                            class="text-xs text-indigo-600 font-semibold">{{ $lecture->stage?->name ?? '—' }}</span>
                                    @endif
                                </td>

                                <td class="py-4 px-6 text-xs">
                                    <span class="px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-bold">
                                        حاضر: {{ $lecture->present_count }}
                                    </span>
                                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold mr-1">
                                        غائب: {{ $lecture->absent_count }}
                                    </span>
                                </td>

                                <td class="py-4 px-6">
                                    @if ($lecture->status === 'running')
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200 animate-pulse">
                                            <span class="w-2 h-2 rounded-full bg-rose-500"></span> جارية الآن
                                        </span>
                                    @elseif($lecture->status === 'completed')
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">منتهية</span>
                                    @else
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">مجدولة</span>
                                    @endif
                                </td>

                                @if ($canViewLecture || $canDeleteLecture)
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            @if ($canViewLecture)
                                                <a href="{{ route('dashboard.lectures.show', $lecture->id) }}"
                                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-bold transition shadow-sm">
                                                    <i class="fa-solid fa-eye"></i>
                                                    <span>الجرد الحي</span>
                                                </a>
                                            @endif

                                            @if ($canDeleteLecture)
                                                <form action="{{ route('dashboard.lectures.destroy', $lecture->id) }}"
                                                    method="POST" class="js-ajax-delete inline-block"
                                                    data-item-name="{{ $lecture->title ?? ($lecture->subject_name ?? 'المحاضرة #' . $lecture->id) }}"
                                                    data-counter="#lectures-count" data-confirm-title="حذف المحاضرة"
                                                    data-confirm-message="سيتم حذف المحاضرة وجميع سجلات الحضور المرتبطة بها نهائياً. هل تريد المتابعة؟"
                                                    data-empty-text="لا توجد محاضرات مسجلة حالياً.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-500 hover:text-red-700 transition"
                                                        title="حذف المحاضرة">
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
                                <td colspan="{{ $lecturesColspan }}" class="py-16 text-center text-slate-400">
                                    <i class="fa-solid fa-video-slash text-3xl mb-2 block"></i>
                                    لا توجد محاضرات مسجلة حالياً.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($lectures->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $lectures->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
