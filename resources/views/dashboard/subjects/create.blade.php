@extends('layouts.dashboard')

@section('title', 'إضافة مادة دراسية')
@section('page_title', 'إضافة مادة دراسية جديدة')
@section('breadcrumb', 'إضافة مادة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">بيانات المادة الدراسية</h3>
                <p class="text-xs text-slate-500 mt-0.5">ربط المادة بالقسم والمرحلة وتحديد أستاذ المادة</p>
            </div>
            <a href="{{ route('dashboard.subjects.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.subjects.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم المادة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="مثال: تعلم الآلة (Machine Learning)"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">رمز المادة (Code)</label>
                    <input type="text" name="code" value="{{ old('code') }}"
                           placeholder="مثال: AI-204"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono uppercase focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي <span class="text-rose-500">*</span></label>
                    <select name="department_id" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">— اختر القسم —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">المرحلة الدراسية <span class="text-rose-500">*</span></label>
                    <select name="stage_id" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">— اختر المرحلة —</option>
                        @foreach($stages as $stg)
                            <option value="{{ $stg->id }}" {{ old('stage_id') == $stg->id ? 'selected' : '' }}>{{ $stg->name }} {{ $stg->group_name ? "({$stg->group_name})" : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">أستاذ المادة (التدريسي)</label>
                    <input type="text" name="teacher_name" value="{{ old('teacher_name') }}"
                           placeholder="مثال: م.م. علي حسن"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">الفصل الدراسي</label>
                        <select name="semester" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                            <option value="first" {{ old('semester') == 'first' ? 'selected' : '' }}>الكورس الأول</option>
                            <option value="second" {{ old('semester') == 'second' ? 'selected' : '' }}>الكورس الثاني</option>
                            <option value="annual" {{ old('semester') == 'annual' ? 'selected' : '' }}>سنوي</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">عدد الوحدات</label>
                        <input type="number" name="units" value="{{ old('units', 3) }}" min="1" max="10"
                               class="w-full px-3 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                    </div>
                </div>

                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked
                           class="w-5 h-5 text-indigo-600 rounded border-slate-300">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">
                        المادة فعّالة في الجدول الدراسي الحالي
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.subjects.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">إلغاء</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-lg shadow-indigo-600/20 transition">
                    <i class="fa-solid fa-floppy-disk ml-1.5"></i> حفظ المادة
                </button>
            </div>
        </form>

    </div>
</div>
@endsection