@extends('layouts.dashboard')

@section('title', 'المواد الدراسية')
@section('page_title', 'إدارة المواد الدراسية والمناهج')
@section('breadcrumb', 'المواد الدراسية')

@section('content')
    <div class="space-y-6">

        <!-- بطاقات الإحصائيات -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">إجمالي المواد</p>
                    <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $subjects['total'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-pink-50 text-pink-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-book-open"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">المواد الفعّالة</p>
                    <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $subjects['active'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">مواد الكورس الأول</p>
                    <h3 class="text-2xl font-extrabold text-indigo-600 mt-1">{{ $subjects['first'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-1"></i>
                </div>
            </div>

            <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-400">مواد الكورس الثاني</p>
                    <h3 class="text-2xl font-extrabold text-purple-600 mt-1">{{ $subjects['second'] }}</h3>
                </div>
                <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                    <i class="fa-solid fa-2"></i>
                </div>
            </div>
        </div>

        <!-- شريط الفلترة والبحث -->
        <div
            class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <form action="{{ route('dashboard.subjects.index') }}" method="GET"
                class="flex flex-wrap items-center gap-2.5 flex-1">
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

                <select name="semester" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                    <option value="">جميع الفصول</option>
                    <option value="first" {{ request('semester') == 'first' ? 'selected' : '' }}>الكورس الأول</option>
                    <option value="second" {{ request('semester') == 'second' ? 'selected' : '' }}>الكورس الثاني</option>
                    <option value="annual" {{ request('semester') == 'annual' ? 'selected' : '' }}>سنوي</option>
                </select>

                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="ابحث باسم المادة أو الأستاذ..."
                        class="w-56 pl-4 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-slate-400 text-xs"></i>
                </div>

                @if (request()->anyFilled(['search', 'department_id', 'stage_id', 'semester']))
                    <a href="{{ route('dashboard.subjects.index') }}"
                        class="p-2 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-xs">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>

            @can('subjects.manage')
                <a href="{{ route('dashboard.subjects.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition shrink-0">
                    <i class="fa-solid fa-plus"></i>
                    <span>إضافة مادة دراسية</span>
                </a>
            @endcan
        </div>

        <!-- جدول المواد -->
        @php
            $subjUser = auth()->user();
            $canViewSubject = $subjUser->can('subjects.view');
            $canManageSubject = $subjUser->can('subjects.manage');
            $canViewDept = $subjUser->can('departments.view');
            $canViewStage = $subjUser->can('stages.view');
            $canEditUser = $subjUser->can('users.edit');
            $subjectsColspan = ($canViewSubject || $canManageSubject) ? 6 : 5;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-4 px-6 font-bold">المادة والرمز</th>
                            <th class="py-4 px-6 font-bold">أستاذ المادة</th>
                            <th class="py-4 px-6 font-bold">القسم والمرحلة</th>
                            <th class="py-4 px-6 font-bold">الفصل / الوحدات</th>
                            <th class="py-4 px-6 font-bold">الحالة</th>
                            @if ($canViewSubject || $canManageSubject)
                                <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($subjects as $subject)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-pink-50 text-pink-600 font-bold flex items-center justify-center">
                                            <i class="fa-solid fa-book"></i>
                                        </div>
                                        <div>
                                            @if ($canViewSubject)
                                                <a href="{{ route('dashboard.subjects.show', $subject->id) }}"
                                                    title="عرض تفاصيل المادة"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                                    {{ $subject->name }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">{{ $subject->name }}</p>
                                            @endif
                                            <span
                                                class="text-xs font-mono text-slate-400">{{ $subject->code ?: 'بدون رمز' }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6 font-medium text-slate-700">
                                    <i class="fa-solid fa-chalkboard-user text-slate-400 ml-1.5"></i>
                                    @if ($canEditUser && $subject->relationLoaded('teachers') && $subject->teachers->isNotEmpty())
                                        @foreach ($subject->teachers as $teacher)
                                            <a href="{{ route('dashboard.users.edit', $teacher->id) }}"
                                                title="تعديل بيانات التدريسي"
                                                class="hover:text-indigo-600 hover:underline transition">{{ $teacher->name }}</a>@if (!$loop->last)، @endif
                                        @endforeach
                                    @else
                                        <span>{{ $subject->display_teacher ?: '— غير محدد —' }}</span>
                                    @endif
                                </td>

                                <td class="py-4 px-6">
                                    @if ($subject->department && $canViewDept)
                                        <a href="{{ route('dashboard.departments.show', $subject->department->id) }}"
                                            title="عرض تفاصيل القسم"
                                            class="font-bold text-slate-700 block text-xs hover:text-indigo-600 hover:underline transition">
                                            {{ $subject->department->name }}
                                        </a>
                                    @else
                                        <span
                                            class="font-bold text-slate-700 block text-xs">{{ $subject->department?->name ?? '—' }}</span>
                                    @endif
                                    @if ($subject->stage && $canViewStage)
                                        <a href="{{ route('dashboard.stages.show', $subject->stage->id) }}"
                                            title="عرض تفاصيل المرحلة"
                                            class="text-xs text-indigo-600 font-semibold hover:underline transition inline-block">
                                            {{ $subject->stage->name }}
                                        </a>
                                    @else
                                        <span
                                            class="text-xs text-indigo-600 font-semibold">{{ $subject->stage?->name ?? '—' }}</span>
                                    @endif
                                </td>

                                <td class="py-4 px-6 text-xs">
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-bold">
                                        @if ($subject->semester === 'first')
                                            الكورس الأول
                                        @elseif($subject->semester === 'second')
                                            الكورس الثاني
                                        @else
                                            نظام سنوي
                                        @endif
                                    </span>
                                    <span class="block text-slate-400 mt-1 mr-1">{{ $subject->units }} وحدات</span>
                                </td>

                                <td class="py-4 px-6">
                                    @if ($subject->is_active)
                                        <span
                                            class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">فعّالة</span>
                                    @else
                                        <span
                                            class="px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500">متوقفة</span>
                                    @endif
                                </td>

                                @if ($canViewSubject || $canManageSubject)
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            @if ($canViewSubject)
                                                <a href="{{ route('dashboard.subjects.show', $subject->id) }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-pink-50 hover:bg-pink-600 text-pink-600 hover:text-white rounded-lg text-xs font-bold transition">
                                                    <i class="fa-solid fa-eye"></i>
                                                    <span>التفاصيل</span>
                                                </a>
                                            @endif

                                            @if ($canManageSubject)
                                                <a href="{{ route('dashboard.subjects.edit', $subject->id) }}"
                                                    class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>

                                                <form action="{{ route('dashboard.subjects.destroy', $subject->id) }}"
                                                    method="POST" class="js-ajax-delete inline-block"
                                                    data-item-name="مادة {{ $subject->name }}" data-counter="#subjects-count"
                                                    data-empty-text="لا توجد مواد دراسية مضافة حالياً.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-500 hover:text-rose-700 transition"
                                                        title="حذف المادة">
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
                                <td colspan="{{ $subjectsColspan }}" class="py-16 text-center text-slate-400">
                                    <i class="fa-solid fa-book-open text-3xl mb-2 block"></i>
                                    لا توجد مواد دراسية مضافة حالياً.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($subjects->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $subjects->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
