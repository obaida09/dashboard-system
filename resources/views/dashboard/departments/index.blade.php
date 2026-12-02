@extends('layouts.dashboard')

@section('title', 'الأقسام العلمية')
@section('page_title', 'إدارة الأقسام العلمية')
@section('breadcrumb', 'الأقسام العلمية')

@section('content')
    <div class="space-y-6">

        <!-- بطاقات الإحصائيات -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">إجمالي الأقسام العلمية</p>
                    <h3 class="text-3xl font-extrabold text-slate-800 mt-2">{{ $stats['total'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">الأقسام الفعّالة</p>
                    <h3 class="text-3xl font-extrabold text-emerald-600 mt-2">{{ $stats['active'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
                <div>
                    <p class="text-sm font-medium text-slate-500">أقسام متوقفة / مؤرشفة</p>
                    <h3 class="text-3xl font-extrabold text-slate-500 mt-2">{{ $stats['inactive'] }}</h3>
                </div>
                <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center text-2xl">
                    <i class="fa-solid fa-ban"></i>
                </div>
            </div>
        </div>

        <!-- شريط البحث والإضافة -->
        <div
            class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800">قائمة الأقسام الأكاديمية المعتمدة</h3>
                <p class="text-xs text-slate-500 mt-0.5">إدارة الأقسام وربط الطلاب والمراحل الدراسية بها</p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <form action="{{ route('dashboard.departments.index') }}" method="GET" class="flex items-center gap-2">
                    <div class="relative">
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="بحث باسم القسم أو الرمز..."
                            class="w-64 pl-4 pr-10 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition">
                        <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-3 text-slate-400 text-sm"></i>
                    </div>
                    @if (request('search'))
                        <a href="{{ route('dashboard.departments.index') }}"
                            class="p-2.5 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-sm">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </form>

                @can('departments.manage')
                    <a href="{{ route('dashboard.departments.create') }}"
                        class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition">
                        <i class="fa-solid fa-plus"></i>
                        <span>إضافة قسم جديد</span>
                    </a>
                @endcan
            </div>
        </div>

        <!-- جدول الأقسام -->
        @php
            $deptUser = auth()->user();
            $canViewDept = $deptUser->can('departments.view');
            $canManageDept = $deptUser->can('departments.manage');
            $canViewStudent = $deptUser->can('students.view');
            $departmentsColspan = ($canViewDept || $canManageDept) ? 7 : 6;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-4 px-6 font-bold">#</th>
                            <th class="py-4 px-6 font-bold">اسم القسم العلمي</th>
                            <th class="py-4 px-6 font-bold">رمز القسم</th>
                            <th class="py-4 px-6 font-bold">رئيس / مقرر القسم</th>
                            <th class="py-4 px-6 font-bold">عدد الطلاب</th>
                            <th class="py-4 px-6 font-bold">الحالة</th>
                            @if ($canViewDept || $canManageDept)
                                <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($departments as $department)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-4 px-6 font-mono font-bold text-slate-500">#{{ $department->id }}</td>

                                <td class="py-4 px-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 font-bold flex items-center justify-center">
                                            <i class="fa-solid fa-microchip"></i>
                                        </div>
                                        <div>
                                            @if ($canViewDept)
                                                <a href="{{ route('dashboard.departments.show', $department->id) }}"
                                                    title="عرض تفاصيل القسم"
                                                    class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition block">
                                                    {{ $department->name }}
                                                </a>
                                            @else
                                                <p class="font-bold text-slate-800">{{ $department->name }}</p>
                                            @endif
                                            <p class="text-xs text-slate-400 truncate max-w-xs">
                                                {{ $department->description ?? 'لا يوجد وصف' }}</p>
                                        </div>
                                    </div>
                                </td>

                                <td class="py-4 px-6">
                                    <span
                                        class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg font-mono text-xs font-bold">
                                        {{ $department->code ?? 'N/A' }}
                                    </span>
                                </td>

                                <td class="py-4 px-6 text-slate-700 font-medium">
                                    {{ $department->head_of_department ?? '— غير محدد —' }}
                                </td>

                                <td class="py-4 px-6">
                                    @if ($canViewStudent)
                                        <a href="{{ route('dashboard.students.index', ['department_id' => $department->id]) }}"
                                            title="عرض طلاب هذا القسم"
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold hover:opacity-85 hover:ring-2 hover:ring-indigo-300/60 transition cursor-pointer">
                                            <i class="fa-solid fa-users text-[10px]"></i>
                                            {{ $department->students_count }} طالب
                                        </a>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">
                                            <i class="fa-solid fa-users text-[10px]"></i>
                                            {{ $department->students_count }} طالب
                                        </span>
                                    @endif
                                </td>

                                <td class="py-4 px-6">
                                    @if ($department->is_active)
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> فعّال
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600">
                                            غير فعّال
                                        </span>
                                    @endif
                                </td>

                                @if ($canViewDept || $canManageDept)
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- زر استعراض القسم وطلابه -->
                                            @if ($canViewDept)
                                                <a href="{{ route('dashboard.departments.show', $department->id) }}"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-50 hover:bg-sky-600 text-sky-600 hover:text-white rounded-lg text-xs font-bold transition"
                                                    title="عرض تفاصيل القسم والطلاب">
                                                    <i class="fa-solid fa-eye"></i>
                                                    <span>التفاصيل</span>
                                                </a>
                                            @endif
                                            @if ($canManageDept)
                                                <a href="{{ route('dashboard.departments.edit', $department->id) }}"
                                                    class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition"
                                                    title="تعديل">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>

                                                <form action="{{ route('dashboard.departments.destroy', $department->id) }}"
                                                    method="POST" class="js-ajax-delete inline-block"
                                                    data-item-name="قسم {{ $department->name }}" data-counter="#departments-count"
                                                    data-empty-text="لا توجد أقسام علمية مضافة حالياً.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-500 hover:text-rose-700 transition"
                                                        title="حذف القسم">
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
                                <td colspan="{{ $departmentsColspan }}" class="py-16 text-center">
                                    <div class="max-w-sm mx-auto">
                                        <div
                                            class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                                            <i class="fa-solid fa-building-columns"></i>
                                        </div>
                                        <h4 class="text-base font-bold text-slate-700">لا توجد أقسام علمية مضافة بعد</h4>
                                        <p class="text-xs text-slate-400 mt-1 mb-5">ابدأ بإضافة الأقسام العلمية للكلية لربط
                                            الطلاب والمراحل الدراسية بها.</p>
                                        @can('departments.manage')
                                            <a href="{{ route('dashboard.departments.create') }}"
                                                class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl hover:bg-indigo-700 transition">
                                                <i class="fa-solid fa-plus"></i>
                                                <span>إضافة أول قسم علمي</span>
                                            </a>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($departments->hasPages())
                <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                    {{ $departments->links() }}
                </div>
            @endif
        </div>

    </div>
@endsection
