@extends('layouts.dashboard')

@section('title', 'تعديل بيانات الطالب')
@section('page_title', 'تحديث بيانات الطالب وتثبيت الهوية')
@section('breadcrumb', 'تعديل طالب')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg">
                    #{{ $student->id }}
                </div>
                <div>
                    <h3 class="text-lg font-bold text-slate-800">{{ $student->name }}</h3>
                    @if($student->is_default)
                        <span class="text-xs text-amber-600 font-semibold">هذا الطالب مسجل باسم افتراضي من نظام الرؤية الحاسوبية</span>
                    @else
                        <span class="text-xs text-emerald-600 font-semibold">طالب معتمد في النظام</span>
                    @endif
                </div>
            </div>
            <a href="{{ route('dashboard.students.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.students.update', $student->id) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- اسم الطالب الرسمي -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">الاسم الثلاثي الرسمي للطالب <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $student->name) }}" required
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    <p class="text-xs text-slate-400 mt-1.5">بمجرد استبدال الاسم الافتراضي وحفظ التعديلات، سيتحول الطالب إلى "هوية مثبتة" تلقائياً.</p>
                </div>

                <!-- الرقم الجامعي -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">الرقم الجامعي</label>
                    <input type="text" name="university_id" value="{{ old('university_id', $student->university_id) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- نوع الدراسة -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">نوع الدراسة</label>
                    <select name="study_type" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="morning" {{ old('study_type', $student->study_type) == 'morning' ? 'selected' : '' }}>دراسة صباحية</option>
                        <option value="evening" {{ old('study_type', $student->study_type) == 'evening' ? 'selected' : '' }}>دراسة مسائية</option>
                    </select>
                </div>

                <!-- القسم العلمي -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي</label>
                    <select name="department_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">— اختر القسم العلمي —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $student->department_id) == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }} {{ $dept->code ? "({$dept->code})" : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <select name="stage_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    <option value="">— اختر المرحلة الدراسية —</option>
                    @foreach($stages as $stg)
                        <option value="{{ $stg->id }}" {{ old('stage_id', $student->stage_id ?? '') == $stg->id ? 'selected' : '' }}>
                            {{ $stg->name }} {{ $stg->group_name ? "({$stg->group_name})" : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.students.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                    إلغاء
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-lg shadow-emerald-600/20 transition">
                    <i class="fa-solid fa-check-double ml-1.5"></i> تحديث وتثبيت الهوية
                </button>
            </div>
        </form>

    </div>
</div>
@endsection