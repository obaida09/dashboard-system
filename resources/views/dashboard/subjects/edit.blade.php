@extends('layouts.dashboard')

@section('title', 'تعديل مادة دراسية')
@section('page_title', 'تعديل بيانات المادة الدراسية')
@section('breadcrumb', 'تعديل مادة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="text-lg font-bold text-slate-800">تعديل: {{ $subject->name }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">تحديث معلومات المادة أو أستاذها</p>
            </div>
            <a href="{{ route('dashboard.subjects.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.subjects.update', $subject->id) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم المادة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $subject->name) }}" required
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">رمز المادة (Code)</label>
                    <input type="text" name="code" value="{{ old('code', $subject->code) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono uppercase focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي <span class="text-rose-500">*</span></label>
                    <select name="department_id" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $subject->department_id) == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">المرحلة الدراسية <span class="text-rose-500">*</span></label>
                    <select name="stage_id" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                        @foreach($stages as $stg)
                            <option value="{{ $stg->id }}" {{ old('stage_id', $subject->stage_id) == $stg->id ? 'selected' : '' }}>{{ $stg->name }} {{ $stg->group_name ? "({$stg->group_name})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">أستاذ المادة</label>
                    <input type="text" name="teacher_name" value="{{ old('teacher_name', $subject->teacher_name) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">الفصل الدراسي</label>
                        <select name="semester" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                            <option value="first" {{ old('semester', $subject->semester) == 'first' ? 'selected' : '' }}>الكورس الأول</option>
                            <option value="second" {{ old('semester', $subject->semester) == 'second' ? 'selected' : '' }}>الكورس الثاني</option>
                            <option value="annual" {{ old('semester', $subject->semester) == 'annual' ? 'selected' : '' }}>سنوي</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">الوحدات</label>
                        <input type="number" name="units" value="{{ old('units', $subject->units) }}" min="1" max="10"
                               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                    </div>
                </div>

                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $subject->is_active) ? 'checked' : '' }}
                           class="w-5 h-5 text-indigo-600 rounded border-slate-300">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">المادة فعّالة حالياً</label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.subjects.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-lg shadow-emerald-600/20 transition">
                    <i class="fa-solid fa-check ml-1.5"></i> حفظ التعديلات
                </button>
            </div>
        </form>

    </div>
</div>
@endsection