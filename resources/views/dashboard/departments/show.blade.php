@extends('layouts.dashboard')

@section('title', 'قسم ' . $department->name)
@section('page_title', 'ملف القسم العلمي والطلاب المنتسبين')
@section('breadcrumb', $department->name)

@section('content')
<div class="space-y-6">

    <!-- 1. بطاقة الهوية والتفاصيل الكاملة للقسم -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <!-- الهيدر العلوي للقسم -->
        <div class="p-6 md:p-8 bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 flex items-center justify-center text-3xl text-sky-400 shrink-0 shadow-lg">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-xl md:text-2xl font-extrabold">{{ $department->name }}</h2>
                        @if($department->code)
                            <span class="px-2.5 py-0.5 rounded-lg text-xs font-mono font-bold bg-indigo-500/20 text-indigo-300 border border-indigo-400/30">
                                {{ $department->code }}
                            </span>
                        @endif
                        @if($department->is_active)
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> قسم فعّال
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                غير فعّال
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 mt-2 max-w-2xl leading-relaxed">
                        {{ $department->description ?: 'لا يوجد وصف مسجل لهذا القسم العلمي حالياً.' }}
                    </p>
                </div>
            </div>

            <!-- أزرار التحكم السريعة بالقسم -->
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @can('students.create')
                    <a href="{{ route('dashboard.students.create', ['department_id' => $department->id]) }}"
                       class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>إضافة طالب للقسم</span>
                    </a>
                @endcan
                @can('departments.manage')
                    <a href="{{ route('dashboard.departments.edit', $department->id) }}"
                       class="px-4 py-2.5 bg-white/10 hover:bg-white/20 text-white text-xs font-bold rounded-xl backdrop-blur-md transition flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span>تعديل</span>
                    </a>
                @endcan
                <a href="{{ route('dashboard.departments.index') }}"
                   class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>عودة</span>
                </a>
            </div>
        </div>

        <!-- شريط البيانات الإدارية والإحصائيات السريعة للقسم -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 divide-y sm:divide-y-0 sm:divide-x sm:divide-x-reverse divide-slate-100 bg-slate-50/60">
            <div class="p-4 text-center">
                <span class="block text-xs text-slate-400 font-medium">رئيس / مقرر القسم</span>
                <span class="font-bold text-slate-800 text-sm mt-1 block truncate">
                    {{ $department->head_of_department ?: '— غير محدد —' }}
                </span>
            </div>
            <div class="p-4 text-center">
                <span class="block text-xs text-slate-400 font-medium">إجمالي طلاب القسم</span>
                <span class="font-extrabold text-indigo-600 text-lg mt-0.5 block">{{ $deptStats['total'] }}</span>
            </div>
            <div class="p-4 text-center">
                <span class="block text-xs text-slate-400 font-medium">هويات مثبتة / افتراضية</span>
                <div class="flex items-center justify-center gap-2 mt-1 text-xs font-bold">
                    <span class="text-emerald-600" title="طلاب معتمدين">{{ $deptStats['verified'] }} مثبت</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-amber-600" title="أسماء افتراضية">{{ $deptStats['default'] }} افتراضي</span>
                </div>
            </div>
            <div class="p-4 text-center">
                <span class="block text-xs text-slate-400 font-medium">نوع الدراسة (صباحي / مسائي)</span>
                <div class="flex items-center justify-center gap-2 mt-1 text-xs font-bold">
                    <span class="text-sky-600">{{ $deptStats['morning'] }} صباحي</span>
                    <span class="text-slate-300">|</span>
                    <span class="text-purple-600">{{ $deptStats['evening'] }} مسائي</span>
                </div>
            </div>
            <div class="p-4 text-center col-span-2 sm:col-span-1">
                <span class="block text-xs text-slate-400 font-medium">تاريخ الإنشاء</span>
                <span class="font-mono text-slate-700 text-xs font-bold mt-1.5 block">
                    {{ $department->created_at ? $department->created_at->format('Y-m-d') : '—' }}
                </span>
            </div>
        </div>
    </div>

    <!-- 2. قسم قائمة الطلاب المنتسبين لهذا القسم -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <!-- رأس الجدول وأدوات الفلترة والبحث داخل القسم -->
        <div class="p-5 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-users text-indigo-600"></i>
                    <span>قائمة طلاب {{ $department->name }}</span>
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">عرض وإدارة جميع الطلاب المسجلين ضمن هذا القسم</p>
            </div>

            <!-- نموذج فلترة وبحث داخل طلاب القسم -->
            <form action="{{ route('dashboard.departments.show', $department->id) }}" method="GET" class="flex flex-wrap items-center gap-2.5">
                <!-- فلترة المرحلة -->
                <select name="stage_id" onchange="this.form.submit()"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">جميع المراحل</option>
                    <option value="1" {{ request('stage_id') == '1' ? 'selected' : '' }}>المرحلة الأولى</option>
                    <option value="2" {{ request('stage_id') == '2' ? 'selected' : '' }}>المرحلة الثانية</option>
                    <option value="3" {{ request('stage_id') == '3' ? 'selected' : '' }}>المرحلة الثالثة</option>
                    <option value="4" {{ request('stage_id') == '4' ? 'selected' : '' }}>المرحلة الرابعة</option>
                </select>

                <!-- فلترة الدراسة -->
                <select name="study_type" onchange="this.form.submit()"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">صباحي ومسائي</option>
                    <option value="morning" {{ request('study_type') == 'morning' ? 'selected' : '' }}>صباحي فقط</option>
                    <option value="evening" {{ request('study_type') == 'evening' ? 'selected' : '' }}>مسائي فقط</option>
                </select>

                <!-- حقل البحث -->
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}"
                           placeholder="ابحث عن طالب في القسم..."
                           class="w-56 pl-4 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none transition">
                    <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-slate-400 text-xs"></i>
                </div>

                @if(request()->anyFilled(['search', 'stage_id', 'study_type']))
                    <a href="{{ route('dashboard.departments.show', $department->id) }}"
                       class="p-2 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-xs" title="إلغاء الفلاتر">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </form>
        </div>

        <!-- جدول الطلاب -->
        @php
            $deptShowUser = auth()->user();
            $canViewStudent = $deptShowUser->can('students.view');
            $canEditStudent = $deptShowUser->can('students.edit');
            $canDeleteStudent = $deptShowUser->can('students.delete');
            $canViewStage = $deptShowUser->can('stages.view');
            $deptStudentsColspan = ($canEditStudent || $canDeleteStudent) ? 7 : 6;
        @endphp
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-3.5 px-6 font-bold"># المعرف</th>
                        <th class="py-3.5 px-6 font-bold">اسم الطالب</th>
                        <th class="py-3.5 px-6 font-bold">الرقم الجامعي</th>
                        <th class="py-3.5 px-6 font-bold">المرحلة</th>
                        <th class="py-3.5 px-6 font-bold">نوع الدراسة</th>
                        <th class="py-3.5 px-6 font-bold">حالة الهوية</th>
                        @if($canEditStudent || $canDeleteStudent)
                            <th class="py-3.5 px-6 font-bold text-center">الإجراءات</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($students as $student)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-3.5 px-6 font-mono font-bold text-slate-500">#{{ $student->id }}</td>

                            <td class="py-3.5 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-lg font-bold flex items-center justify-center text-xs {{ $student->is_default ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' }}">
                                        {{ mb_substr($student->name, 0, 1) }}
                                    </div>
                                    @if($canViewStudent)
                                        <a href="{{ route('dashboard.students.show', $student->id) }}"
                                           title="عرض ملف الطالب"
                                           class="font-bold text-slate-800 hover:text-indigo-600 hover:underline transition">
                                            {{ $student->name }}
                                        </a>
                                    @else
                                        <span class="font-bold text-slate-800">{{ $student->name }}</span>
                                    @endif
                                </div>
                            </td>

                            <td class="py-3.5 px-6 font-mono text-slate-600 text-xs">
                                {{ $student->university_id ?: '— غير محدد —' }}
                            </td>

                            <td class="py-3.5 px-6">
                                @if($student->stage_id && $canViewStage)
                                    <a href="{{ route('dashboard.stages.show', $student->stage_id) }}"
                                       title="عرض تفاصيل المرحلة"
                                       class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold hover:opacity-85 hover:ring-2 hover:ring-indigo-300/60 transition cursor-pointer">
                                        {{ $student->stage?->name ?? ('المرحلة ' . $student->stage_id) }}
                                    </a>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-bold">
                                        {{ $student->stage?->name ?? ('المرحلة ' . ($student->stage_id ?? 1)) }}
                                    </span>
                                @endif
                            </td>

                            <td class="py-3.5 px-6 text-xs font-semibold">
                                @if($student->study_type === 'evening')
                                    <span class="text-purple-600"><i class="fa-regular fa-moon ml-1"></i>مسائي</span>
                                @else
                                    <span class="text-sky-600"><i class="fa-regular fa-sun ml-1"></i>صباحي</span>
                                @endif
                            </td>

                            <td class="py-3.5 px-6">
                                @if($student->is_default)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-ping"></span> افتراضي (AI)
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[10px]"></i> معتمد
                                    </span>
                                @endif
                            </td>

                            @if($canEditStudent || $canDeleteStudent)
                                <td class="py-3.5 px-6 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($canEditStudent)
                                            <a href="{{ route('dashboard.students.edit', $student->id) }}"
                                               class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white rounded-lg text-xs font-bold transition">
                                                <i class="fa-solid fa-pen-to-square ml-1"></i> تعديل
                                            </a>
                                        @endif

                                        @if($canDeleteStudent)
                                            <form action="{{ route('dashboard.students.destroy', $student->id) }}" method="POST"
                                                  onsubmit="return confirm('هل أنت متأكد من حذف هذا الطالب؟');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="حذف">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $deptStudentsColspan }}" class="py-14 text-center">
                                <div class="max-w-xs mx-auto">
                                    <div class="w-14 h-14 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-3">
                                        <i class="fa-solid fa-users-slash"></i>
                                    </div>
                                    <h4 class="text-sm font-bold text-slate-700">لا يوجد طلاب في هذا القسم</h4>
                                    <p class="text-xs text-slate-400 mt-1 mb-4">لم يتم تسجيل أو العثور على طلاب مطابقين ضمن قسم {{ $department->name }}.</p>
                                    @can('students.create')
                                        <a href="{{ route('dashboard.students.create', ['department_id' => $department->id]) }}"
                                           class="inline-flex items-center gap-1.5 px-3.5 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl hover:bg-indigo-700 transition">
                                            <i class="fa-solid fa-plus"></i>
                                            <span>إضافة طالب لهذا القسم</span>
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($students->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $students->links() }}
            </div>
        @endif
    </div>

</div>
@endsection