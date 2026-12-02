@extends('layouts.dashboard')

@section('title', 'المراحل والشعب الدراسية')
@section('page_title', 'إدارة المراحل والشعب الدراسية')
@section('breadcrumb', 'المراحل الدراسية')

@section('content')
    <div class="space-y-6">

        <!-- بطاقات الإحصائيات -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">إجمالي المراحل والشعب</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $stages['total'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-layer-group"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">المراحل الفعّالة</p>
                    <h3 class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stages['active'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">الطلاب الموزعين على المراحل</p>
                    <h3 class="text-3xl font-extrabold text-indigo-600 mt-2">{{ $stages['students'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
        </div>

        <!-- شريط الفلترة والبحث والإضافة -->
        <div
            class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">قائمة المراحل الدراسية</h3>
                <p class="text-xs text-slate-500 mt-0.5">تنظيم المستويات الدراسية والشعب لكل قسم علمي</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form action="{{ route('dashboard.stages.index') }}" method="GET"
                    class="flex flex-wrap items-center gap-2">
                    <select name="department_id" onchange="this.form.submit()"
                        class="px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">جميع الأقسام</option>
                        @foreach ($departments as $dept)
                            <option value="{{ $dept->id }}"
                                {{ request('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>

                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="بحث باسم المرحلة أو الشعبة..."
                            class="w-56 pl-4 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition">
                        <i class="fa-solid fa-magnifying-glass absolute right-3 top-3 text-slate-400 text-xs"></i>
                    </div>

                    @if (request()->anyFilled(['search', 'department_id']))
                        <a href="{{ route('dashboard.stages.index') }}"
                            class="p-2.5 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-xs">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </form>

                @can('stages.manage')
                    <a href="{{ route('dashboard.stages.create') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition">
                        <i class="fa-solid fa-plus"></i>
                        <span>إضافة مرحلة جديدة</span>
                    </a>
                @endcan
            </div>
        </div>

        <!-- جدول المراحل -->
        @php
            $stgUser = auth()->user();
            $canViewStage = $stgUser->can('stages.view');
            $canManageStage = $stgUser->can('stages.manage');
            $canViewDept = $stgUser->can('departments.view');
            $canViewStudent = $stgUser->can('students.view');
            $stagesColspan = ($canViewStage || $canManageStage) ? 8 : 7;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-4 px-6 font-bold">#</th>
                            <th class="py-4 px-6 font-bold">اسم المرحلة والشعبة</th>
                            <th class="py-4 px-6 font-bold">المستوى</th>
                            <th class="py-4 px-6 font-bold">القسم العلمي</th>
                            <th class="py-4 px-6 font-bold">السنة الدراسية</th>
                            <th class="py-4 px-6 font-bold">عدد الطلاب</th>
                            <th class="py-4 px-6 font-bold">الحالة</th>
                            @if ($canViewStage || $canManageStage)
                                <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($stages as $stage)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-4 px-6 font-mono font-bold text-slate-500">#{{ $stage->id }}</td>

                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 font-extrabold flex items-center justify-center">
                                            L{{ $stage->level }}
                                        </div>
                                        <div>
                                            @if ($canViewStage)
                                                <a href="{{ route('dashboard.stages.show', $stage->id) }}"
                                                    title="عرض تفاصيل المرحلة"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                                    {{ $stage->name }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">{{ $stage->name }}</p>
                                            @endif
                                            <span class="text-xs text-slate-400">
                                                {{ $stage->group_name ? 'الشعبة / الكروب: ' . $stage->group_name : 'عام (جميع الشعب)' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold">
                                        المستوى {{ $stage->level }}
                                    </span>
                                </td>

                                <td class="py-4 px-6 font-medium text-slate-700">
                                    @if ($stage->department && $canViewDept)
                                        <a href="{{ route('dashboard.departments.show', $stage->department->id) }}"
                                            title="عرض تفاصيل القسم"
                                            class="hover:text-indigo-600 hover:underline transition">
                                            {{ $stage->department->name }}
                                        </a>
                                    @else
                                        <span>{{ $stage->department?->name ?? '— عام لجميع الأقسام —' }}</span>
                                    @endif
                                </td>

                                <td class="py-4 px-6 font-mono text-xs text-slate-500">
                                    {{ $stage->academic_year ?? '—' }}
                                </td>

                                <td class="py-4 px-6">
                                    @if ($canViewStudent)
                                        <a href="{{ route('dashboard.students.index', ['stage_id' => $stage->id]) }}"
                                            title="عرض طلاب هذه المرحلة"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold hover:opacity-85 hover:ring-2 hover:ring-indigo-300/60 transition cursor-pointer">
                                            <i class="fa-solid fa-users text-[10px]"></i>
                                            {{ $stage->students_count ?? 0 }} طالب
                                        </a>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                                            <i class="fa-solid fa-users text-[10px]"></i>
                                            {{ $stage->students_count ?? 0 }} طالب
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-6">
                                    @if ($stage->is_active)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> فعّالة
                                        </span>
                                    @else
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500">متوقفة</span>
                                    @endif
                                </td>

                                @if ($canViewStage || $canManageStage)
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            @if ($canViewStage)
                                                <a href="{{ route('dashboard.stages.show', $stage->id) }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-purple-50 hover:bg-purple-600 text-purple-600 hover:text-white rounded-lg text-xs font-bold transition"
                                                    title="عرض طلاب المرحلة">
                                                    <i class="fa-solid fa-eye"></i>
                                                    <span>التفاصيل</span>
                                                </a>
                                            @endif

                                            @if ($canManageStage)
                                                <a href="{{ route('dashboard.stages.edit', $stage->id) }}"
                                                    class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                                                    title="تعديل">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>

                                                <form action="{{ route('dashboard.stages.destroy', $stage->id) }}" method="POST"
                                                    class="js-ajax-delete inline-block" data-item-name="{{ $stage->name }}"
                                                    data-counter="#stages-count"
                                                    data-empty-text="لا توجد مراحل دراسية مضافة حالياً.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-500 hover:text-rose-700 transition"
                                                        title="حذف المرحلة">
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
                                <td colspan="{{ $stagesColspan }}" class="py-16 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div
                                            class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                                            <i class="fa-solid fa-layer-group"></i>
                                        </div>
                                        <h4 class="text-base font-bold text-slate-700">لا توجد مراحل دراسية مضافة</h4>
                                        <p class="text-xs text-slate-400 mt-1 mb-5">قم بإضافة المراحل الدراسية (الأولى،
                                            الثانية، الثالثة، الرابعة) لتوزيع الطلاب عليها.</p>
                                        @can('stages.manage')
                                            <a href="{{ route('dashboard.stages.create') }}"
                                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl hover:bg-indigo-700 transition">
                                                <i class="fa-solid fa-plus"></i>
                                                <span>إضافة أول مرحلة دراسية</span>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($stages->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $stages->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
