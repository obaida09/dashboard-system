@extends('layouts.dashboard')

@section('title', 'تعديل قاعة دراسية')
@section('page_title', 'تعديل بيانات القاعة ورابط الكاميرا')
@section('breadcrumb', 'تعديل قاعة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <div>
                <h3 class="text-lg font-bold text-slate-800">تعديل: {{ $classroom->name }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">تحديث اسم القاعة أو رابط بث الكاميرا الخاص بها</p>
            </div>
            <a href="{{ route('dashboard.classrooms.index') }}" class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>عودة</span>
            </a>
        </div>

        <form action="{{ route('dashboard.classrooms.update', $classroom->id) }}" method="POST" class="p-6 space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم القاعة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $classroom->name) }}" required
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">رمز القاعة (Code)</label>
                    <input type="text" name="code" value="{{ old('code', $classroom->code) }}"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono uppercase outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">رابط بث الكاميرا (Camera URL) <span class="text-rose-500">*</span></label>
                    <input type="text" name="camera_url" value="{{ old('camera_url', $classroom->camera_url) }}" required
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">السعة الاستيعابية (عدد المقاعد)</label>
                    <input type="number" name="capacity" value="{{ old('capacity', $classroom->capacity) }}" min="1"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                </div>

                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1"
                           {{ old('is_active', $classroom->is_active) ? 'checked' : '' }}
                           class="w-5 h-5 text-indigo-600 rounded">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">القاعة فعّالة ومتاحة للبث</label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.classrooms.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold">إلغاء</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-check ml-1.5"></i> حفظ التعديلات
                </button>
            </div>
        </form>
    </div>
</div>
@endsection