@extends('layouts.dashboard')

@section('title', 'إضافة قاعة جديدة')
@section('page_title', 'إضافة قاعة دراسية وربط الكاميرا')
@section('breadcrumb', 'إضافة قاعة')

@section('content')
<div class="max-w-3xl mx-auto">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100">
            <h3 class="text-lg font-bold text-slate-800">بيانات القاعة والكاميرا</h3>
            <p class="text-xs text-slate-500 mt-0.5">حدد اسم القاعة ورابط البث الخاص بكاميرتها (IP Webcam)</p>
        </div>

        <form action="{{ route('dashboard.classrooms.store') }}" method="POST" class="p-6 space-y-6">
            @csrf

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">اسم القاعة الدراسية <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="مثال: قاعة الذكاء الاصطناعي 101"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">رمز القاعة (Code)</label>
                    <input type="text" name="code" value="{{ old('code') }}" placeholder="مثال: LAB-101"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono uppercase outline-none">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-bold text-slate-700 mb-2">رابط بث الكاميرا (Camera URL) <span class="text-rose-500">*</span></label>
                    <input type="text" name="camera_url" value="{{ old('camera_url', 'http://192.168.0.104:8080/video') }}" required
                           placeholder="مثال: http://192.168.0.104:8080/video"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono outline-none">
                    <p class="text-xs text-slate-400 mt-1">الرابط الصادر من تطبيق IP Webcam على هاتف القاعة.</p>
                </div>

                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">السعة الاستيعابية (عدد المقاعد)</label>
                    <input type="number" name="capacity" value="{{ old('capacity', 50) }}" min="1"
                           class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                </div>

                <div class="md:col-span-2 flex items-center gap-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <input type="checkbox" name="is_active" id="is_active" value="1" checked class="w-5 h-5 text-indigo-600 rounded">
                    <label for="is_active" class="text-sm font-bold text-slate-700 cursor-pointer">القاعة فعّالة ومتاحة للبث</label>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard.classrooms.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold">إلغاء</a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                    <i class="fa-solid fa-floppy-disk ml-1.5"></i> حفظ القاعة والكاميرا
                </button>
            </div>
        </form>
    </div>
</div>
@endsection