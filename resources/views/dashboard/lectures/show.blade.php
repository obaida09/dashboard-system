@extends('layouts.dashboard')

@section('title', 'الجرد الحي: ' . $lecture->title)
@section('page_title', 'شاشة الجرد الحي ورصد الحضور والغياب')
@section('breadcrumb', 'الجرد الحي')

@section('content')
    <div class="space-y-6" x-data="{ autoRefresh: true }" x-init="setInterval(() => { if (autoRefresh) { window.location.reload(); } }, 5000)">

        <!-- بطاقة رأس المحاضرة وأزرار التحكم -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div
                class="p-6 md:p-8 bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <div class="flex items-center gap-3">
                        <h2 class="text-xl md:text-2xl font-extrabold">{{ $lecture->title }}</h2>
                        @if ($lecture->status === 'running')
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-500 text-white animate-pulse">
                                <span class="w-2 h-2 rounded-full bg-white"></span> رصد الكاميرا نشط الآن
                            </span>
                        @elseif($lecture->status === 'completed')
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-700 text-slate-300">محاضرة
                                منتهية</span>
                        @else
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500 text-slate-950">مجدولة</span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-300 mt-2">
                        المادة: <span class="text-white font-bold">{{ $lecture->subject->name ?? '' }}</span>
                        — القاعة: <span class="text-indigo-300 font-bold">{{ $lecture->classroom->name ?? '' }}</span>
                        — التدريسي: <span class="text-white font-bold">{{ $lecture->teacher_name ?: 'غير محدد' }}</span>
                    </p>
                </div>

                <!-- أزرار بدء / إنهاء المحاضرة -->
                <div class="flex items-center gap-3 shrink-0">
                    @if ($lecture->status !== 'running')
                        <form action="{{ route('dashboard.lectures.start', $lecture->id) }}" method="POST">
                            @csrf
                            <button type="submit"
                                class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                                <i class="fa-solid fa-play"></i> بدء المحاضرة
                            </button>
                        </form>
                    @else
                        <form action="{{ route('dashboard.lectures.end', $lecture->id) }}" method="POST"
                            onsubmit="return confirm('هل أنت متأكد من إنهاء المحاضرة واعتماد الحضور؟');">
                            @csrf
                            <button type="submit"
                                class="px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold transition flex items-center gap-2">
                                <i class="fa-solid fa-stop"></i> إنهاء المحاضرة
                            </button>
                        </form>
                    @endif

                    <a href="{{ route('dashboard.lectures.index') }}"
                        class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                        عودة
                    </a>
                </div>
            </div>

            <!-- إحصائيات الجرد الحي -->
            <div
                class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 sm:divide-x sm:divide-x-reverse divide-slate-100 bg-slate-50/80 text-center text-xs">
                <div class="p-3.5">
                    <span class="text-slate-400">إجمالي الطلبة</span>
                    <span class="font-extrabold text-slate-800 text-base mt-0.5 block">{{ $rosterStats['total'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-emerald-600 font-medium">حاضر</span>
                    <span
                        class="font-extrabold text-emerald-600 text-base mt-0.5 block">{{ $rosterStats['present'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-amber-600 font-medium">متأخر</span>
                    <span class="font-extrabold text-amber-600 text-base mt-0.5 block">{{ $rosterStats['late'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-rose-600 font-medium">غائب</span>
                    <span class="font-extrabold text-rose-600 text-base mt-0.5 block">{{ $rosterStats['absent'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-purple-600 font-medium">مجاز</span>
                    <span
                        class="font-extrabold text-purple-600 text-base mt-0.5 block">{{ $rosterStats['excused'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-slate-500 font-medium">مغادرة (تسرب)</span>
                    <span
                        class="font-extrabold text-slate-700 text-base mt-0.5 block">{{ $rosterStats['left_early'] }}</span>
                </div>
            </div>
        </div>

        <!-- جدول الكشف الحي -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <h3 class="text-base font-bold text-slate-800">كشف حضور الطلاب اللحظي</h3>
                    <label
                        class="flex items-center gap-2 text-xs text-slate-500 cursor-pointer bg-slate-100 px-3 py-1.5 rounded-xl">
                        <input type="checkbox" x-model="autoRefresh" class="rounded text-indigo-600">
                        <span>تحديث تلقائي (كل 5 ثوانٍ)</span>
                    </label>
                </div>

                <form action="{{ route('dashboard.lectures.show', $lecture->id) }}" method="GET"
                    class="flex items-center gap-2">
                    <select name="status" onchange="this.form.submit()"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none">
                        <option value="">جميع الحالات</option>
                        <option value="present" {{ request('status') == 'present' ? 'selected' : '' }}>حاضر</option>
                        <option value="late" {{ request('status') == 'late' ? 'selected' : '' }}>متأخر</option>
                        <option value="absent" {{ request('status') == 'absent' ? 'selected' : '' }}>غائب</option>
                    </select>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث عن طالب..."
                        class="w-48 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                            <th class="py-3.5 px-6 font-bold">#</th>
                            <th class="py-3.5 px-6 font-bold">اسم الطالب</th>
                            <th class="py-3.5 px-6 font-bold">الرقم الجامعي</th>
                            <th class="py-3.5 px-6 font-bold">وقت الدخول</th>
                            <th class="py-3.5 px-6 font-bold">مدة التواجد</th>
                            <th class="py-3.5 px-6 font-bold">الحالة</th>
                            <th class="py-3.5 px-6 font-bold text-center">تعديل يدوي (تغيير الحالة)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($attendances as $att)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-slate-500">#{{ $att->student->id ?? '' }}</td>
                                <td class="py-3.5 px-6 font-bold text-slate-800">
                                    <a href="{{ route('dashboard.students.show', $att->student->id ?? 0) }}"
                                        class="hover:underline">
                                        {{ $att->student->name ?? 'طالب محذوف' }}
                                    </a>
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-600">
                                    {{ $att->student->university_id ?: '—' }}</td>
                                <td class="py-3.5 px-6 font-mono text-xs text-indigo-600">
                                    {{ $att->first_seen_at ? $att->first_seen_at->format('H:i:s') : '—' }}
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-600">
                                    {{ $att->total_minutes > 0 ? $att->total_minutes . ' دقيقة' : '—' }}
                                </td>
                                <td class="py-3.5 px-6">
                                    @if ($att->status === 'present')
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">حاضر</span>
                                    @elseif($att->status === 'late')
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">متأخر</span>
                                    @elseif($att->status === 'left_early')
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">مغادرة
                                            مبكرة</span>
                                    @elseif($att->status === 'excused')
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-purple-50 text-purple-700 border border-purple-200">مجاز</span>
                                    @else
                                        <span
                                            class="px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">غائب</span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 text-center">
                                    <form
                                        action="{{ route('dashboard.lectures.attendance.update', [$lecture->id, $att->id]) }}"
                                        method="POST" class="inline-flex items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" onchange="this.form.submit()"
                                            class="px-2.5 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold outline-none">
                                            <option value="present" {{ $att->status == 'present' ? 'selected' : '' }}>حاضر
                                            </option>
                                            <option value="late" {{ $att->status == 'late' ? 'selected' : '' }}>متأخر
                                            </option>
                                            <option value="absent" {{ $att->status == 'absent' ? 'selected' : '' }}>غائب
                                            </option>
                                            <option value="excused" {{ $att->status == 'excused' ? 'selected' : '' }}>مجاز
                                            </option>
                                            <option value="left_early"
                                                {{ $att->status == 'left_early' ? 'selected' : '' }}>تسرب</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-slate-400">لا توجد سجلات حضور مطابقة.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- شاشة البث الحي المستقلة (لا تؤثر أبداً على استقرار الصفحة) -->
        @if ($lecture->status === 'running')
            <div class="bg-slate-900 rounded-2xl overflow-hidden border border-slate-800 shadow-lg">
                <div class="p-3.5 bg-slate-800/90 flex items-center justify-between text-white text-xs font-bold">
                    <span class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-ping"></span>
                        البث الحي لمعالجة الذكاء الاصطناعي (YuNet + ArcFace)
                    </span>
                    <span class="text-slate-300 font-mono">القاعة: {{ $lecture->classroom->name ?? '101' }}</span>
                </div>

                <!-- استخدام iframe يمنع البث من إعادة تحميل الصفحة أو التأثير على الجدول -->
                <div
                    class="relative aspect-video max-h-[480px] w-full bg-black flex items-center justify-center overflow-hidden">
                    {{-- <iframe src="http://127.0.0.1:8765/stream.mjpg" class="w-full h-full border-0 bg-black"
                        scrolling="no">
                    </iframe> --}}
                </div>
            </div>
        @endif

    </div>
@endsection
