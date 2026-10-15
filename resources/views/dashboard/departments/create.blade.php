@extends('layouts.dashboard')

@section('title', 'إضافة قسم علمي')
@section('page_title', 'إضافة قسم علمي جديد')
@section('breadcrumb', 'إضافة قسم')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-bold text-slate-800">بيانات القسم العلمي</h3>
                <p class="text-xs text-slate-500 mt-0.5">أدخل اسم القسم ورمزه الأكاديمي لاعتماده في النظام</p>
            </div>
            <a href="{{ route('dashboard.departments.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة للقائمة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.departments.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- اسم القسم -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم القسم العلمي <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           placeholder="مثال: هندسة الذكاء الاصطناعي"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- رمز القسم -->
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">رمز القسم (Code)</label>
                    <input type="text" name="code" value="{{ old('code') }}"
                           placeholder="مثال: AI-ENG"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono uppercase focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- رئيس أو مقرر القسم -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم رئيس / مقرر القسم</label>
                    <input type="text" name="head_of_department" value="{{ old('head_of_department') }}"
                           placeholder="مثال: د. أحمد محمد"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                </div>

                <!-- وصف القسم -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">وصف أو ملاحظات عن القسم</label>
                    <textarea name="description" rows="3"
                              placeholder="نبذة مختصرة عن القسم..."
                              class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">{{ old('description') }}</textarea>
                </div>

                <!-- تفعيل القسم -->
                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked
                           class="w-5 h-5 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">
                        تفعيل القسم فوراً (يظهر في قوائم تسجيل الطلاب والمحاضرات)
                    </label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.departments.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                    إلغاء
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold shadow-lg shadow-indigo-600/20 transition">
                    <i class="fa-solid fa-floppy-disk ml-1.5"></i> حفظ القسم العلمي
                </button>
            </div>
        </form>

    </div>
</div>
@endsection