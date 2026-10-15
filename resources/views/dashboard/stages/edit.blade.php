@extends('layouts.dashboard')

@section('title', 'تعديل مرحلة دراسية')
@section('page_title', 'تعديل بيانات المرحلة الدراسية')
@section('breadcrumb', 'تعديل مرحلة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="text-lg font-bold text-slate-800">تعديل: {{ $stage->name }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">تحديث المستوى أو الشعبة أو القسم المرتبط</p>
            </div>
            <a href="{{ route('dashboard.stages.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.stages.update', $stage->id) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم المرحلة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $stage->name) }}" required
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">المستوى الأكاديمي (Level) <span class="text-rose-500">*</span></label>
                    <select name="level" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        @for($i = 1; $i <= 5; $i++)
                            <option value="{{ $i }}" {{ old('level', $stage->level) == $i ? 'selected' : '' }}>المستوى ({{ $i }})</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم الشعبة / الكروب</label>
                    <input type="text" name="group_name" value="{{ old('group_name', $stage->group_name) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي التابع له</label>
                    <select name="department_id" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <option value="">— مرحلة عامة (لجميع الأقسام) —</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept->id }}" {{ old('department_id', $stage->department_id) == $dept->id ? 'selected' : '' }}>
                                {{ $dept->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">السنة الدراسية</label>
                    <input type="text" name="academic_year" value="{{ old('academic_year', $stage->academic_year) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $stage->is_active) ? 'checked' : '' }}
                           class="w-5 h-5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">
                        المرحلة فعّالة حالياً
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.stages.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                    إلغاء
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-lg shadow-emerald-600/20 transition">
                    <i class="fa-solid fa-check ml-1.5"></i> حفظ التعديلات
                </button>
            </div>
        </form>

    </div>
</div>
@endsection