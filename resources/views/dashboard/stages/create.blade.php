@extends('layouts.dashboard')

@section('title', 'إضافة مرحلة دراسية')
@section('page_title', 'إضافة مرحلة / شعبة دراسية جديدة')
@section('breadcrumb', 'إضافة مرحلة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">بيانات المرحلة الدراسية</h3>
                <p class="text-xs text-slate-500 mt-0.5">حدد اسم المرحلة والمستوى والقسم العلمي التابع لها</p>
            </div>
            <a href="{{ route('dashboard.stages.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة للقائمة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.stages.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- اسم المرحلة -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم المرحلة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="مثال: المرحلة الأولى"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- المستوى الرقمي -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">المستوى الأكاديمي (Level) <span class="text-rose-500">*</span></label>
                    <select name="level" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="1" {{ old('level') == 1 ? 'selected' : '' }}>المستوى الأول (1)</option>
                        <option value="2" {{ old('level') == 2 ? 'selected' : '' }}>المستوى الثاني (2)</option>
                        <option value="3" {{ old('level') == 3 ? 'selected' : '' }}>المستوى الثالث (3)</option>
                        <option value="4" {{ old('level') == 4 ? 'selected' : '' }}>المستوى الرابع (4)</option>
                        <option value="5" {{ old('level') == 5 ? 'selected' : '' }}>المستوى الخامس (5)</option>
                    </select>
                </div>

                <!-- الشعبة / الكروب -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم الشعبة / الكروب (اختياري)</label>
                    <input type="text" name="group_name" value="{{ old('group_name') }}"
                           placeholder="مثال: شعبة A أو كروب B"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- القسم العلمي -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي التابع له</label>
                    <select name="department_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">— مرحلة عامة (لجميع الأقسام) —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id') == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- السنة الدراسية -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">السنة الدراسية</label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', '2025-2026') }}"
                           placeholder="مثال: 2025-2026"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- تفعيل المرحلة -->
                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked
                           class="w-5 h-5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">
                        تفعيل المرحلة الدراسية فوراً
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.stages.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                    إلغاء
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-lg shadow-indigo-600/20 transition">
                    <i class="fa-solid fa-floppy-disk ml-1.5"></i> حفظ المرحلة
                </button>
            </div>
        </form>

    </div>
</div>
@endsection