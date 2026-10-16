@extends('layouts.dashboard')

@section('title', 'فتح محاضرة جديدة')
@section('page_title', 'بدء أو جدولة محاضرة جديدة')
@section('breadcrumb', 'محاضرة جديدة')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h3 class="text-lg font-bold text-slate-800">إعدادات جلسة المحاضرة</h3>
                <p class="text-xs text-slate-500 mt-0.5">اختر المادة والقاعة الدراسية لتجهيز كشف الحضور التلقائي</p>
            </div>

            <form action="{{ route('dashboard.lectures.store') }}" method="POST" class="p-6 space-y-6">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">اختر المادة الدراسية <span
                                class="text-rose-500">*</span></label>
                        <select name="subject_id" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                            <option value="">— اختر المادة —</option>
                            @foreach ($subjects as $subj)
                                <option value="{{ $subj->id }}">
                                    {{ $subj->name }} ({{ $subj->department->name ?? '' }} —
                                    {{ $subj->stage->name ?? '' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">عنوان أو موضوع المحاضرة</label>
                        <input type="text" name="title" value="{{ old('title') }}"
                            placeholder="مثال: المحاضرة الأولى - مقدمة الشبكات"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">اختر القاعة الدراسية والكاميرا <span
                                class="text-rose-500">*</span></label>
                        <select name="classroom_id" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                            <option value="">— اختر القاعة —</option>
                            @foreach (\App\Models\Classroom::where('is_active', true)->get() as $room)
                                <option value="{{ $room->id }}">{{ $room->name }} (الكاميرا: {{ $room->camera_url }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">نوع الدراسة <span
                                class="text-rose-500">*</span></label>
                        <select name="study_type"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                            <option value="morning">دراسة صباحية</option>
                            <option value="evening">دراسة مسائية</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">فترة السماح للتأخير (بالدقائق)</label>
                        <input type="number" name="grace_period_minutes" value="15" min="0" max="60"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm outline-none">
                    </div>

                    <div class="md:col-span-2 flex items-center gap-3 bg-indigo-50 p-4 rounded-xl border border-indigo-200">
                        <input type="checkbox" name="start_now" id="start_now" value="1" checked
                            class="w-5 h-5 text-indigo-600 rounded">
                        <label for="start_now" class="text-sm font-bold text-indigo-950 cursor-pointer">
                            بدء المحاضرة الآن فوراً (تفعيل استقبال رصد الكاميرا اللحظي)
                        </label>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard.lectures.index') }}"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold">إلغاء</a>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold transition">
                        <i class="fa-solid fa-circle-play ml-1.5"></i> حفظ وبدء المحاضرة
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection
