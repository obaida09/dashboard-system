@extends('layouts.dashboard')

@section('title', 'فتح محاضرة جديدة')
@section('page_title', 'فتح محاضرة جديدة وبدء الجرد')
@section('breadcrumb', 'فتح محاضرة')

@section('content')
<div class="max-w-3xl mx-auto bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
    <div class="p-6 border-b border-slate-100 bg-slate-50/50">
        <h3 class="text-base font-extrabold text-slate-800">بيانات المحاضرة والقاعة</h3>
        <p class="text-xs text-slate-500 mt-1">
            عند حفظ المحاضرة، سيقوم النظام تلقائياً بجلب جميع طلاب <strong>القسم والمرحلة المحددة</strong> وتسجيلهم في الكشف بحالة "غائب" لحين رصدهم أمام الكاميرا.
        </p>
    </div>

    <form action="{{ route('dashboard.lectures.store') }}" method="POST" class="p-6 space-y-5">
        @csrf

        <!-- 1. القسم والمرحلة -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">القسم العلمي <span class="text-rose-500">*</span></label>
                <select name="department_id" id="department_select" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 outline-none">
                    <option value="">-- اختر القسم --</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                            {{ $dept->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">المرحلة الدراسية <span class="text-rose-500">*</span></label>
                <select name="stage_id" id="stage_select" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 outline-none">
                    <option value="">-- اختر المرحلة --</option>
                    @foreach($stages as $stage)
                        <option value="{{ $stage->id }}"
                                data-department="{{ $stage->department_id }}"
                                {{ old('stage_id') == $stage->id ? 'selected' : '' }}>
                            {{ $stage->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- 2. المادة الدراسية والقاعة -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">المادة الدراسية <span class="text-rose-500">*</span></label>
                <select name="subject_id" id="subject_select" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 outline-none">
                    <option value="">-- اختر المادة --</option>
                    @foreach($subjects as $subject)
                        <option value="{{ $subject->id }}"
                                data-department="{{ $subject->department_id }}"
                                data-stage="{{ $subject->stage_id }}"
                                {{ old('subject_id') == $subject->id ? 'selected' : '' }}>
                            {{ $subject->name }} ({{ $subject->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">القاعة / الكاميرا <span class="text-rose-500">*</span></label>
                <select name="classroom_id" required
                        class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold text-slate-700 focus:bg-white focus:border-indigo-500 outline-none">
                    @foreach($classrooms as $room)
                        <option value="{{ $room->id }}" {{ old('classroom_id') == $room->id ? 'selected' : '' }}>
                            {{ $room->name }} (كاميرا: {{ $room->camera_source }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- 3. عنوان المحاضرة، الأستاذ، ومهلة التأخير -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="sm:col-span-1">
                <label class="block text-xs font-bold text-slate-700 mb-1.5">عنوان المحاضرة <span class="text-rose-500">*</span></label>
                <input type="text" name="title" id="lecture_title" value="{{ old('title', 'محاضرة أسبوعية') }}" required
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">أستاذ المادة</label>
                <input type="text" name="teacher_name" value="{{ old('teacher_name', auth()->user()->name) }}"
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">مهلة السماح بالتأخير (دقيقة)</label>
                <input type="number" name="grace_period_minutes" value="{{ old('grace_period_minutes', 15) }}" min="1" max="120" required
                       class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-800 focus:bg-white focus:border-indigo-500 outline-none">
            </div>
        </div>

        <!-- 4. خيار التشغيل الفوري -->
        <div class="p-4 rounded-xl bg-indigo-50/70 border border-indigo-100 flex items-center justify-between">
            <div>
                <label for="start_now" class="text-xs font-extrabold text-indigo-950 cursor-pointer">بدء المحاضرة وتشغيل كاميرا الذكاء الاصطناعي فوراً</label>
                <p class="text-[11px] text-indigo-700 mt-0.5">سيتم تصفير الكشف كـ "غائب" لجميع طلاب المرحلة وبدء الرصد اللحظي</p>
            </div>
            <input type="checkbox" name="start_now" id="start_now" value="1" checked
                   class="w-5 h-5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
        </div>

        <div class="pt-3 flex items-center justify-end gap-3 border-t border-slate-100">
            <a href="{{ route('dashboard.lectures.index') }}" class="px-4 py-2.5 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">إلغاء</a>
            <button type="submit" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold shadow-md transition">
                إنشاء المحاضرة وبدء الرصد
            </button>
        </div>
    </form>
</div>

<script>
    // فلترة المراحل والمواد تلقائياً حسب القسم والمرحلة المختارة
    const deptSelect = document.getElementById('department_select');
    const stageSelect = document.getElementById('stage_select');
    const subjectSelect = document.getElementById('subject_select');

    function filterStages() {
        const deptId = deptSelect.value;
        Array.from(stageSelect.options).forEach(opt => {
            if (!opt.value) return;
            const match = !deptId || opt.dataset.department === deptId;
            opt.hidden = !match;
            if (!match && opt.selected) opt.selected = false;
        });
        filterSubjects();
    }

    function filterSubjects() {
        const deptId = deptSelect.value;
        const stageId = stageSelect.value;
        Array.from(subjectSelect.options).forEach(opt => {
            if (!opt.value) return;
            const matchDept = !deptId || opt.dataset.department === deptId;
            const matchStage = !stageId || opt.dataset.stage === stageId;
            opt.hidden = !(matchDept && matchStage);
            if (opt.hidden && opt.selected) opt.selected = false;
        });
    }

    deptSelect.addEventListener('change', filterStages);
    stageSelect.addEventListener('change', filterSubjects);
    window.addEventListener('DOMContentLoaded', filterStages);
</script>
@endsection