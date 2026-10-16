@extends('layouts.dashboard')

@section('title', 'إضافة طالب جديد')
@section('page_title', 'إضافة طالب يدوياً')
@section('breadcrumb', 'إضافة طالب')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-bold text-slate-800">بيانات الطالب الجديد</h3>
                    <p class="text-xs text-slate-500 mt-0.5">أدخل المعلومات الأكاديمية للطالب لتسجيله في قاعدة البيانات</p>
                </div>
                <a href="{{ route('dashboard.students.index') }}"
                    class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>عودة للقائمة</span>
                </a>
            </div>

            <form action="{{ route('dashboard.students.store') }}" method="POST" class="p-6 space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- اسم الطالب الثلاثي -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">اسم الطالب الكامل <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" required
                            placeholder="مثال: عبيدة محمد الجوراني"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>

                    <!-- الرقم الجامعي -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">الرقم الجامعي / الهوية</label>
                        <input type="text" name="university_id" value="{{ old('university_id') }}"
                            placeholder="مثال: AI-2026-001"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>

                    <!-- نوع الدراسة -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">نوع الدراسة <span
                                class="text-rose-500">*</span></label>
                        <select name="study_type"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="morning" {{ old('study_type') == 'morning' ? 'selected' : '' }}>دراسة صباحية
                            </option>
                            <option value="evening" {{ old('study_type') == 'evening' ? 'selected' : '' }}>دراسة مسائية
                            </option>
                        </select>
                    </div>

                    <!-- القسم العلمي -->
                    <!-- القسم العلمي والمرحلة الدراسية المرتبطة ديناميكياً -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{
                        departmentId: '{{ old('department_id', $student->department_id ?? '') }}',
                        stageId: '{{ old('stage_id', $student->stage_id ?? '') }}',
                        allStages: [
                            @foreach ($stages as $stg)
                 { id: '{{ $stg->id }}', name: '{{ $stg->name }} {{ $stg->group_name ? "({$stg->group_name})" : '' }}', deptId: '{{ $stg->department_id }}' }, @endforeach
                        ],
                        get filteredStages() {
                            if (!this.departmentId) return [];
                            // يرجع المراحل الخاصة بالقسم المختار فقط، أو المراحل العامة (التي deptId فيها فارغ)
                            return this.allStages.filter(s => s.deptId == this.departmentId || s.deptId == '');
                        }
                    }">

                        <!-- 1. القسم العلمي -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي <span
                                    class="text-rose-500">*</span></label>
                            <select name="department_id" x-model="departmentId" @change="stageId = ''" required
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option value="">— اختر القسم العلمي —</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 2. المرحلة الدراسية (تتصفح وتتحدث تلقائياً حسب القسم المختار) -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">المرحلة الدراسية <span
                                    class="text-rose-500">*</span></label>
                            <select name="stage_id" x-model="stageId" required :disabled="!departmentId"
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none disabled:opacity-50">
                                <option value="">— اختر القسم أولاً —</option>
                                <template x-for="stg in filteredStages" :key="stg.id">
                                    <option :value="stg.id" x-text="stg.name" :selected="stg.id == stageId"></option>
                                </template>
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">يتم عرض المراحل الخاصة بالقسم المختار حصراً.</p>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard.students.index') }}"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                        إلغاء
                    </a>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-lg shadow-indigo-600/20 transition">
                        <i class="fa-solid fa-floppy-disk ml-1.5"></i> حفظ بيانات الطالب
                    </button>
                </div>
            </form>

        </div>
    </div>
@endsection
