@extends('layouts.dashboard')

@section('title', 'الجرد الحي: ' . $lecture->title)
@section('page_title', 'شاشة الجرد الحي ورصد الحضور والغياب')
@section('breadcrumb', 'الجرد الحي')

@section('content')



    <style>
        .ai-alert-box {
            display: none;
            direction: rtl;
            margin: 12px 0;
            padding: 14px 18px;
            border-radius: 12px;
            font-family: system-ui, sans-serif;
            border: 1px solid transparent;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        }

        .ai-alert-danger {
            background: #fef2f2;
            border-color: #ef4444;
            color: #991b1b;
        }

        .ai-alert-warning {
            background: #fffbeb;
            border-color: #f59e0b;
            color: #92400e;
        }

        .ai-alert-success {
            background: #f0fdf4;
            border-color: #22c55e;
            color: #166534;
        }

        .ai-alert-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }

        .ai-alert-head {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 700;
            font-size: 15px;
        }

        .ai-pulse-dot {
            width: 11px;
            height: 11px;
            border-radius: 50%;
            background: #dc2626;
            animation: aiPulse 1.2s infinite;
            flex-shrink: 0;
        }

        .ai-alert-warning .ai-pulse-dot {
            background: #d97706;
        }

        .ai-alert-success .ai-pulse-dot {
            background: #16a34a;
            animation: none;
        }

        @keyframes aiPulse {
            0% {
                transform: scale(1);
                opacity: 1;
            }

            50% {
                transform: scale(1.4);
                opacity: 0.45;
            }

            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        .ai-alert-msg {
            margin: 6px 0 0 0;
            font-size: 13.5px;
            line-height: 1.6;
        }

        .ai-alert-tech {
            margin-top: 6px;
            font-size: 12px;
            opacity: 0.8;
            font-family: Consolas, monospace;
            direction: ltr;
            text-align: left;
        }

        .ai-alert-meta {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .ai-down-badge {
            background: rgba(0, 0, 0, 0.08);
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 12.5px;
            font-weight: 700;
        }

        .ai-btn-check {
            background: #1e293b;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 12.5px;
            cursor: pointer;
            font-weight: 600;
        }

        .ai-btn-check:hover {
            opacity: 0.9;
        }
    </style>

    <div id="ai-stream-alert" class="ai-alert-box" role="alert" aria-live="assertive">
        <div class="ai-alert-row">
            <div>
                <div class="ai-alert-head">
                    <span class="ai-pulse-dot"></span>
                    <span id="ai-alert-title">تنبيه البث المباشر</span>
                </div>
                <p id="ai-alert-msg" class="ai-alert-msg"></p>
                <div id="ai-alert-tech" class="ai-alert-tech" style="display:none;"></div>
            </div>
            <div class="ai-alert-meta">
                <span id="ai-down-timer" class="ai-down-badge" style="display:none;"></span>
                <button type="button" class="ai-btn-check" onclick="window.checkAiStreamStatus(true)">
                    فحص الآن
                </button>
            </div>
        </div>
    </div>

    <script>
        (function() {
            const STATUS_URL = @json(route('dashboard.ai.stream.status'));
            const alertBox = document.getElementById('ai-stream-alert');
            const titleEl = document.getElementById('ai-alert-title');
            const msgEl = document.getElementById('ai-alert-msg');
            const techEl = document.getElementById('ai-alert-tech');
            const timerEl = document.getElementById('ai-down-timer');

            if (!alertBox) return;

            let wasAlerting = false;
            let isChecking = false;
            let hideSuccessTimeout = null;

            function formatDuration(sec) {
                const s = Math.max(0, parseInt(sec, 10) || 0);
                const mins = Math.floor(s / 60);
                const rem = s % 60;
                return mins === 0 ?
                    `مدة التوقف: ${rem} ثانية` :
                    `مدة التوقف: ${mins} دقيقة و ${rem} ثانية`;
            }

            function playWarningBeep() {
                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    if (!Ctx) return;
                    const ctx = new Ctx();
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(880, ctx.currentTime);
                    gain.gain.setValueAtTime(0.08, ctx.currentTime);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start();
                    osc.stop(ctx.currentTime + 0.18);
                    osc.onended = () => ctx.close().catch(() => {});
                } catch (_) {}
            }

            function reloadStreamImages() {
                document.querySelectorAll('img[src*="8765/stream.mjpg"], img[src*="8765/frame.jpg"]').forEach((img) => {
                    const base = img.src.split('?')[0];
                    img.src = `${base}?t=${Date.now()}`;
                });
            }

            function showBox(typeClass, title, message, techText, downSec) {
                if (hideSuccessTimeout) {
                    clearTimeout(hideSuccessTimeout);
                    hideSuccessTimeout = null;
                }
                alertBox.className = `ai-alert-box ${typeClass}`;
                alertBox.style.display = 'block';
                titleEl.textContent = title;
                msgEl.textContent = message;

                if (techText) {
                    techEl.textContent = techText;
                    techEl.style.display = 'block';
                } else {
                    techEl.style.display = 'none';
                }

                if (downSec && downSec > 0) {
                    timerEl.textContent = formatDuration(downSec);
                    timerEl.style.display = 'inline-block';
                } else {
                    timerEl.style.display = 'none';
                }
            }

            async function checkAiStreamStatus(manual = false) {
                if (isChecking) return;
                if (!manual && document.hidden) return;

                isChecking = true;
                try {
                    const res = await fetch(`${STATUS_URL}?t=${Date.now()}`, {
                        cache: 'no-store',
                        headers: {
                            'Accept': 'application/json'
                        }
                    });
                    if (!res.ok) return;

                    const d = await res.json();

                    if (!d.lecture_running) {
                        alertBox.style.display = 'none';
                        wasAlerting = false;
                        return;
                    }

                    if (d.alert) {
                        const cls = d.severity === 'warning' ? 'ai-alert-warning' : 'ai-alert-danger';
                        showBox(cls, d.title, d.message, d.technical_error || '', d.down_seconds || 0);
                        if (!wasAlerting) playWarningBeep();
                        wasAlerting = true;
                    } else if (wasAlerting || manual) {
                        wasAlerting = false;
                        reloadStreamImages();
                        showBox(
                            'ai-alert-success',
                            'تمت استعادة البث بنجاح ✓',
                            'عادت الكاميرا للعمل واستؤنف رصد الحضور تلقائياً.',
                            '',
                            0
                        );
                        hideSuccessTimeout = setTimeout(() => {
                            alertBox.style.display = 'none';
                        }, 5000);
                    }
                } catch (_) {
                    showBox(
                        'ai-alert-warning',
                        'تعذر فحص حالة البث',
                        'فشل الاتصال بخادم لوحة التحكم للتحقق من حالة الكاميرا.',
                        '',
                        0
                    );
                } finally {
                    isChecking = false;
                }
            }

            window.checkAiStreamStatus = checkAiStreamStatus;
            checkAiStreamStatus();
            setInterval(() => checkAiStreamStatus(false), 3000);
        })();
    </script>

    <div class="space-y-6" x-data="{
        autoRefresh: {{ $lecture->status === 'running' ? 'true' : 'false' }},
        isFetching: false,
        async syncSilently() {
            if (!this.autoRefresh || this.isFetching) return;
            // عدم مقاطعة المستخدم إذا كان يكتب في خانة البحث أو يفتح قائمة تغيير الحالة
            if (['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
    
            this.isFetching = true;
            try {
                const res = await fetch(window.location.href, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store'
                });
                if (!res.ok) return;
    
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
    
                // 1. تحديث شريط الإحصائيات الستة بصمت
                const newStats = doc.getElementById('live-roster-stats');
                const curStats = document.getElementById('live-roster-stats');
                if (newStats && curStats) {
                    curStats.innerHTML = newStats.innerHTML;
                }
    
                // 2. تحديث جدول الطلاب بصمت دون إعادة تحميل الصفحة
                const newTbody = doc.getElementById('live-attendance-tbody');
                const curTbody = document.getElementById('live-attendance-tbody');
                if (newTbody && curTbody) {
                    curTbody.innerHTML = newTbody.innerHTML;
                }
            } catch (e) {
                console.warn('Silent sync skipped:', e);
            } finally {
                this.isFetching = false;
            }
        }
    }" x-init="setInterval(() => syncSilently(), 4000)">

        <!-- بطاقة رأس المحاضرة وأزرار التحكم -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div
                class="p-6 md:p-8 bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div>
                    <!-- شريط فحص التوقيت الحي بين Laravel وقاعدة البيانات -->
                    <div class="mt-3 pt-3 border-t border-white/10 flex flex-wrap items-center gap-3 text-xs font-mono">
                        <span class="px-2.5 py-1 rounded-lg bg-white/10 text-slate-300">
                            مهلة السماح: {{ $lecture->grace_period_minutes ?? 15 }} دقيقة
                        </span>
                    </div>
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
                    @php
                        $lecUser = auth()->user();
                        $canViewSubject = $lecUser->can('subjects.view');
                        $canViewDept = $lecUser->can('departments.view');
                        $canViewStage = $lecUser->can('stages.view');
                        $canViewClassroom = $lecUser->can('classrooms.view');
                    @endphp
                    <p class="text-xs text-slate-300 mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                        <span>
                            المادة:
                            @if ($lecture->subject && $canViewSubject)
                                <a href="{{ route('dashboard.subjects.show', $lecture->subject->id) }}"
                                    title="عرض تفاصيل المادة"
                                    class="text-white font-bold hover:text-indigo-300 hover:underline transition">
                                    {{ $lecture->subject->name }}
                                </a>
                            @else
                                <span class="text-white font-bold">{{ $lecture->subject?->name ?? '—' }}</span>
                            @endif
                        </span>
                        <span>—</span>
                        <span>
                            القسم:
                            @if ($lecture->department && $canViewDept)
                                <a href="{{ route('dashboard.departments.show', $lecture->department->id) }}"
                                    title="عرض تفاصيل القسم"
                                    class="text-indigo-200 font-bold hover:text-white hover:underline transition">
                                    {{ $lecture->department->name }}
                                </a>
                            @else
                                <span class="text-indigo-200 font-bold">{{ $lecture->department?->name ?? '—' }}</span>
                            @endif
                        </span>
                        <span>—</span>
                        <span>
                            المرحلة:
                            @if ($lecture->stage && $canViewStage)
                                <a href="{{ route('dashboard.stages.show', $lecture->stage->id) }}"
                                    title="عرض تفاصيل المرحلة"
                                    class="text-indigo-200 font-bold hover:text-white hover:underline transition">
                                    {{ $lecture->stage->name }}
                                </a>
                            @else
                                <span class="text-indigo-200 font-bold">{{ $lecture->stage?->name ?? '—' }}</span>
                            @endif
                        </span>
                        <span>—</span>
                        <span>
                            القاعة:
                            @if ($lecture->classroom_id && $lecture->classroom && $canViewClassroom)
                                <a href="{{ route('dashboard.classrooms.index', ['search' => $lecture->classroom->name]) }}"
                                    title="عرض القاعة في قائمة القاعات"
                                    class="text-indigo-300 font-bold hover:text-white hover:underline transition">
                                    {{ $lecture->classroom->name }}
                                </a>
                            @else
                                <span class="text-indigo-300 font-bold">{{ $lecture->classroom?->name ?? '—' }}</span>
                            @endif
                        </span>
                        <span>—</span>
                        <span>التدريسي: <span class="text-white font-bold">{{ $lecture->teacher_name ?: 'غير محدد' }}</span></span>
                    </p>
                </div>

                <!-- أزرار بدء / إنهاء المحاضرة -->
                <div class="flex items-center gap-3 shrink-0">
                    @if ($lecture->status !== 'running')
                        @can('lectures.start')
                            <form action="{{ route('dashboard.lectures.start', $lecture->id) }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="px-4 py-2.5 bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                                    <i class="fa-solid fa-play"></i> بدء المحاضرة
                                </button>
                            </form>
                        @endcan
                    @else
                        @can('lectures.end')
                            <form action="{{ route('dashboard.lectures.end', $lecture->id) }}" method="POST"
                                class="js-confirm-submit" data-confirm-title="إنهاء المحاضرة"
                                data-confirm-message="هل أنت متأكد من إنهاء المحاضرة واعتماد سجل الحضور والغياب النهائي؟"
                                data-confirm-text="نعم، أنهِ المحاضرة">
                                @csrf
                                <button type="submit"
                                    class="px-4 py-2.5 bg-rose-600 hover:bg-rose-500 text-white text-xs font-bold rounded-xl transition flex items-center gap-2">
                                    <i class="fa-solid fa-stop"></i> إنهاء المحاضرة
                                </button>
                            </form>
                        @endcan

                        {{-- زر فتح البث المباشر في تبويب مستقل --}}
                        @canany(['lectures.view', 'ai_engine.manage'])
                            <a href="http://127.0.0.1:8765/" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-sm transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                <span>فتح البث</span>
                            </a>
                        @endcanany
                    @endif

                    <a href="{{ route('dashboard.lectures.index') }}"
                        class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition">
                        عودة
                    </a>
                </div>
            </div>

            <!-- إحصائيات الجرد الحي (تتحدث بصمت عبر المعرف live-roster-stats) -->
            <div id="live-roster-stats"
                class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 divide-y sm:divide-y-0 sm:divide-x sm:divide-x-reverse divide-slate-100 bg-slate-50/80 text-center text-xs">
                <div class="p-3.5">
                    <span class="text-slate-400">إجمالي الطلبة</span>
                    <span data-stat="total"
                        class="font-extrabold text-slate-800 text-base mt-0.5 block">{{ $rosterStats['total'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-emerald-600 font-medium">حاضر</span>
                    <span data-stat="present"
                        class="font-extrabold text-emerald-600 text-base mt-0.5 block">{{ $rosterStats['present'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-amber-600 font-medium">متأخر</span>
                    <span data-stat="late"
                        class="font-extrabold text-amber-600 text-base mt-0.5 block">{{ $rosterStats['late'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-rose-600 font-medium">غائب</span>
                    <span data-stat="absent"
                        class="font-extrabold text-rose-600 text-base mt-0.5 block">{{ $rosterStats['absent'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-purple-600 font-medium">مجاز</span>
                    <span data-stat="excused"
                        class="font-extrabold text-purple-600 text-base mt-0.5 block">{{ $rosterStats['excused'] }}</span>
                </div>
                <div class="p-3.5">
                    <span class="text-slate-500 font-medium">مغادرة (تسرب)</span>
                    <span data-stat="left_early"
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
                        class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer bg-slate-100 px-3 py-1.5 rounded-xl select-none">
                        <input type="checkbox" x-model="autoRefresh" class="rounded text-indigo-600">
                        <span>مزامنة حية بالخلفية (بدون إعادة تحميل)</span>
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
                    @php
                        $canEditAttendance =
                            auth()->user()->can('attendances.update') &&
                            ($lecture->status !== 'completed' || auth()->user()->can('attendances.override_completed'));
                        $canViewStudent = auth()->user()->can('students.view');
                    @endphp

                    <tbody id="live-attendance-tbody" class="divide-y divide-slate-100 text-sm">
                        @forelse($attendances as $att)
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-slate-500">#{{ $att->student?->id ?? '—' }}</td>
                                <td class="py-3.5 px-6 font-bold text-slate-800">
                                    @if ($att->student && $canViewStudent)
                                        <a href="{{ route('dashboard.students.show', $att->student->id) }}"
                                            title="عرض ملف الطالب"
                                            class="hover:text-indigo-600 hover:underline transition">
                                            {{ $att->student->name }}
                                        </a>
                                    @else
                                        <span class="{{ $att->student ? '' : 'text-slate-400' }}">
                                            {{ $att->student?->name ?? 'طالب محذوف' }}
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-600">
                                    {{ $att->student?->university_id ?: '—' }}
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-indigo-600">
                                    {{ $att->first_seen_at ? $att->first_seen_at->format('H:i:s') : '—' }}
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-600">
                                    @if ($att->total_minutes > 0)
                                        {{ $att->total_minutes }} دقيقة
                                    @elseif ($att->first_seen_at && $att->last_seen_at)
                                        {{ max(1, (int) $att->first_seen_at->diffInMinutes($att->last_seen_at)) }} دقيقة
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 js-status-cell">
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
                                    @if ($canEditAttendance)
                                        <select
                                            data-url="{{ route('dashboard.lectures.attendance.update', [$lecture->id, $att->id]) }}"
                                            data-prev="{{ $att->status }}"
                                            class="js-attendance-status px-2.5 py-1 bg-slate-50 border border-slate-200 rounded-lg text-xs font-bold outline-none cursor-pointer">
                                            <option value="present" @selected($att->status == 'present')>حاضر</option>
                                            <option value="late" @selected($att->status == 'late')>متأخر</option>
                                            <option value="absent" @selected($att->status == 'absent')>غائب</option>
                                            <option value="excused" @selected($att->status == 'excused')>مجاز</option>
                                            <option value="left_early" @selected($att->status == 'left_early')>تسرب</option>
                                        </select>
                                    @else
                                        <span
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-400 text-xs font-bold">
                                            <i class="fa-solid fa-lock text-[10px]"></i>
                                            {{ $lecture->status === 'completed' ? 'مغلق' : 'للعرض فقط' }}
                                        </span>
                                    @endif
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
    </div>
@endsection
