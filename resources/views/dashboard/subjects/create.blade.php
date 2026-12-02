@extends('layouts.dashboard')

@section('title', 'إضافة مادة دراسية')
@section('page_title', 'إضافة مادة دراسية جديدة')
@section('breadcrumb', 'إضافة مادة')

@section('content')
    @php
        $defaultDeptId = old(
            'department_id',
            ! auth()->user()->isAdmin()
                ? auth()->user()->department_id
                : ($departments->count() === 1 ? $departments->first()->id : '')
        );
        $selectedStageId = old('stage_id', '');
        $selectedTeacherId = old('teacher_id', '');
        $isActive = old('is_active', true);
    @endphp

    <div class="max-w-3xl mx-auto">
        <form action="{{ route('dashboard.subjects.store') }}" method="POST"
            class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            @csrf

            <!-- رأس البطاقة -->
            <div class="p-6 border-b border-slate-100">
                <h2 class="text-lg font-extrabold text-slate-800">إضافة مادة دراسية جديدة</h2>
                <p class="text-xs text-slate-500 mt-1">أدخل بيانات المادة وحدد القسم العلمي وأستاذ المادة التابع له</p>
            </div>

            <!-- الحقول -->
            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- اسم المادة -->
                    <div>
                        <label for="subject-name" class="block text-sm font-bold text-slate-700 mb-2">
                            اسم المادة الدراسية <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="subject-name" name="name" value="{{ old('name') }}" required
                            placeholder="مثال: البرمجة المهيكلة (C++)"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:bg-white focus:border-indigo-500 transition">
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- رمز المادة (اختياري) -->
                    <div>
                        <label for="subject-code" class="block text-sm font-bold text-slate-700 mb-2">
                            رمز المادة <span class="text-xs font-normal text-slate-400">(اختياري)</span>
                        </label>
                        <input type="text" id="subject-code" name="code" value="{{ old('code') }}"
                            placeholder="مثال: AI-102"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono outline-none focus:bg-white focus:border-indigo-500 transition">
                        @error('code')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- القسم العلمي -->
                <div>
                    <label for="subject-department-select" class="block text-sm font-bold text-slate-700 mb-2">
                        القسم العلمي <span class="text-rose-500">*</span>
                    </label>
                    <select id="subject-department-select" name="department_id" required
                        class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-bold outline-none focus:bg-white focus:border-indigo-500 transition">
                        @if (auth()->user()->isAdmin())
                            <option value="">— اختر القسم العلمي —</option>
                        @endif
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) $defaultDeptId === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('department_id')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- المرحلة الدراسية (تتفلتر تلقائياً حسب القسم) -->
                    <div>
                        <label for="subject-stage-select" class="block text-sm font-bold text-slate-700 mb-2">
                            المرحلة الدراسية
                        </label>
                        <select id="subject-stage-select" name="stage_id" data-selected="{{ $selectedStageId }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:bg-white focus:border-indigo-500 transition">
                            <option value="">— اختر المرحلة —</option>
                        </select>
                        @error('stage_id')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- أستاذ المادة (تدريسيو القسم المختار فقط) -->
                    <div>
                        <label for="subject-teacher-select" class="block text-sm font-bold text-slate-700 mb-2">
                            أستاذ المادة
                        </label>
                        <select id="subject-teacher-select" name="teacher_id" data-selected="{{ $selectedTeacherId }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none focus:bg-white focus:border-indigo-500 transition">
                            <option value="">— اختر أستاذ المادة —</option>
                        </select>
                        <p id="teacher-helper-note" class="text-[11px] text-slate-400 mt-1">
                            تظهر فقط أسماء التدريسيين التابعين للقسم المختار.
                        </p>
                        @error('teacher_id')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- حالة المادة -->
                <div class="pt-4 border-t border-slate-100">
                    <input type="hidden" name="is_active" value="0">
                    <label class="inline-flex items-center gap-2.5 text-sm font-bold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_active" value="1" @checked($isActive)
                            class="rounded text-indigo-600 border-slate-300">
                        <span>المادة فعّالة ومتاحة لفتح المحاضرات</span>
                    </label>
                </div>
            </div>

            <!-- أزرار الحفظ والإلغاء -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.subjects.index') }}"
                    class="px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-xl transition">
                    إلغاء
                </a>
                <button type="submit"
                    class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-sm transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> حفظ المادة
                </button>
            </div>
        </form>
    </div>

    <script>
        (function () {
            const STAGES = @json($stages ?? []);
            const LECTURERS = @json($lecturers ?? []);

            const deptSelect = document.getElementById('subject-department-select');
            const stageSelect = document.getElementById('subject-stage-select');
            const teacherSelect = document.getElementById('subject-teacher-select');

            if (!deptSelect) return;

            let initStage = stageSelect ? String(stageSelect.dataset.selected || '') : '';
            let initTeacher = teacherSelect ? String(teacherSelect.dataset.selected || '') : '';

            function fillSelect(selectEl, items, selectedVal, emptyDeptText, defaultText, noItemsText) {
                if (!selectEl) return;
                const deptId = String(deptSelect.value || '');
                const filtered = deptId
                    ? items.filter((item) => String(item.department_id) === deptId)
                    : [];

                selectEl.innerHTML = '';

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = !deptId
                    ? emptyDeptText
                    : (filtered.length ? defaultText : noItemsText);
                selectEl.appendChild(placeholder);

                filtered.forEach((item) => {
                    const opt = document.createElement('option');
                    opt.value = String(item.id);
                    opt.textContent = item.name;
                    if (String(item.id) === selectedVal) {
                        opt.selected = true;
                    }
                    selectEl.appendChild(opt);
                });
            }

            function syncDepartmentDependentFields() {
                const currentStage = initStage || (stageSelect ? String(stageSelect.value || '') : '');
                const currentTeacher = initTeacher || (teacherSelect ? String(teacherSelect.value || '') : '');
                initStage = '';
                initTeacher = '';

                fillSelect(
                    stageSelect,
                    STAGES,
                    currentStage,
                    '— اختر القسم العلمي أولاً —',
                    '— اختر المرحلة (اختياري) —',
                    '— لا توجد مراحل في هذا القسم —'
                );

                fillSelect(
                    teacherSelect,
                    LECTURERS,
                    currentTeacher,
                    '— اختر القسم العلمي أولاً —',
                    '— اختر أستاذ المادة —',
                    '— لا يوجد تدريسيون في هذا القسم —'
                );
            }

            deptSelect.addEventListener('change', syncDepartmentDependentFields);
            syncDepartmentDependentFields();
        })();
    </script>
@endsection