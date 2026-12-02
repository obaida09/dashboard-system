@extends('layouts.dashboard')

@section('title', 'بصمات الوجوه (AI Samples)')
@section('page_title', 'معرض بصمات الوجوه ومستويات المسافة')
@section('breadcrumb', 'بصمات الوجوه')

@section('content')
<div class="space-y-6" x-data="{ mergeModalOpen: false }">

    <!-- 1. بطاقات إحصائيات المسافات (Near, Medium, Far) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">إجمالي البصمات المخزنة</p>
                <h3 class="text-2xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</h3>
                <span class="text-[11px] text-slate-400">متجهات 512-D ArcFace</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-face-viewfinder"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">المستوى القريب (Near)</p>
                <h3 class="text-2xl font-extrabold text-emerald-600 mt-1">{{ $stats['near'] }}</h3>
                <span class="text-[11px] text-emerald-600/80">دقة عالية (نقطة العبور)</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">المستوى المتوسط (Medium)</p>
                <h3 class="text-2xl font-extrabold text-sky-600 mt-1">{{ $stats['medium'] }}</h3>
                <span class="text-[11px] text-sky-600/80">وسط القاعة الدراسية</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-people-arrows"></i>
            </div>
        </div>

        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-xs font-bold text-slate-400">المستوى البعيد (Far)</p>
                <h3 class="text-2xl font-extrabold text-purple-600 mt-1">{{ $stats['far'] }}</h3>
                <span class="text-[11px] text-purple-600/80">الصفوف الخلفية البعيدة</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-binoculars"></i>
            </div>
        </div>
    </div>

    <!-- 2. أداة دمج الطلاب المكررين (Collapsible Panel) -->
    @can('face_samples.delete')
        <div class="bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 rounded-2xl p-5 text-white shadow-md">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex items-center gap-3.5">
                    <div class="w-11 h-11 rounded-xl bg-white/10 border border-white/15 flex items-center justify-center text-amber-400 text-lg shrink-0">
                        <i class="fa-solid fa-code-merge"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold">أداة دمج الهويات المكررة (Merge Duplicate Students)</h3>
                        <p class="text-xs text-slate-300 mt-0.5">إذا سجلت الكاميرا طالباً مرتين باسم افتراضي مختلف، يمكنك دمج بصماتهما في ملف واحد.</p>
                    </div>
                </div>
                <button @click="mergeModalOpen = !mergeModalOpen"
                        class="px-4 py-2 bg-amber-500 hover:bg-amber-400 text-slate-950 font-extrabold text-xs rounded-xl transition shrink-0 flex items-center gap-2">
                    <i class="fa-solid fa-wand-magic-sparkles"></i>
                    <span x-text="mergeModalOpen ? 'إغلاق أداة الدمج' : 'فتح أداة الدمج'"></span>
                </button>
            </div>

            <!-- نموذج الدمج المنسدل -->
            <form x-show="mergeModalOpen" x-cloak action="{{ route('dashboard.face-samples.merge') }}" method="POST"
                  class="mt-5 pt-5 border-t border-white/10 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">1. الطالب المكرر (سيتم نقل بصماته وحذفه):</label>
                    <select name="source_student_id" required class="w-full px-3.5 py-2.5 bg-slate-800 border border-slate-700 rounded-xl text-xs text-white outline-none">
                        <option value="">— اختر السجل المكرر —</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">#{{ $st->id }} - {{ $st->name }} {{$st->is_default ? '(افتراضي)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-300 mb-1.5">2. الطالب الأصلي المعتمد (تُنقل البصمات إليه):</label>
                    <select name="target_student_id" required class="w-full px-3.5 py-2.5 bg-slate-800 border border-slate-700 rounded-xl text-xs text-white outline-none">
                        <option value="">— اختر الطالب الأصلي —</option>
                        @foreach($students as $st)
                            <option value="{{ $st->id }}">#{{ $st->id }} - {{ $st->name }} {{ !$st->is_default ? '(معتمد)' : '' }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <button type="submit" onclick="return confirm('هل أنت متأكد من نقل كافة البصمات وحذف السجل المكرر؟');"
                            class="w-full py-2.5 px-4 bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-extrabold text-xs rounded-xl transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-check-double"></i>
                        <span>تنفيذ الدمج ونقل البصمات</span>
                    </button>
                </div>
            </form>
        </div>
    @endcan

    <!-- 3. شريط الفلترة والبحث -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <!-- أزرار فلترة المسافة السريعة -->
        <div class="flex flex-wrap items-center gap-2 bg-slate-100 p-1.5 rounded-xl w-fit">
            <a href="{{ route('dashboard.face-samples.index', request()->except('level', 'page')) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ !request('level') ? 'bg-white text-indigo-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                الكل ({{ $stats['total'] }})
            </a>
            <a href="{{ route('dashboard.face-samples.index', array_merge(request()->except('page'), ['level' => 'near'])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('level') === 'near' ? 'bg-white text-emerald-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                قريب - Near ({{ $stats['near'] }})
            </a>
            <a href="{{ route('dashboard.face-samples.index', array_merge(request()->except('page'), ['level' => 'medium'])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('level') === 'medium' ? 'bg-white text-sky-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                متوسط - Medium ({{ $stats['medium'] }})
            </a>
            <a href="{{ route('dashboard.face-samples.index', array_merge(request()->except('page'), ['level' => 'far'])) }}"
               class="px-3.5 py-1.5 rounded-lg text-xs font-bold transition {{ request('level') === 'far' ? 'bg-white text-purple-600 shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                بعيد - Far ({{ $stats['far'] }})
            </a>
        </div>

        <!-- فلترة حسب الطالب أو البحث -->
        <form action="{{ route('dashboard.face-samples.index') }}" method="GET" class="flex flex-wrap items-center gap-2.5">
            @if(request('level'))
                <input type="hidden" name="level" value="{{ request('level') }}">
            @endif

            <select name="student_id" onchange="this.form.submit()"
                    class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold text-slate-700 outline-none">
                <option value="">جميع الطلاب</option>
                @foreach($students as $st)
                    <option value="{{ $st->id }}" {{ request('student_id') == $st->id ? 'selected' : '' }}>
                        {{ $st->name }} (#{{ $st->id }})
                    </option>
                @endforeach
            </select>

            <div class="relative">
                <input type="text" name="search" value="{{ request('search') }}"
                       placeholder="ابحث باسم الطالب..."
                       class="w-52 pl-4 pr-9 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                <i class="fa-solid fa-magnifying-glass absolute right-3 top-2.5 text-slate-400 text-xs"></i>
            </div>

            @if(request()->anyFilled(['search', 'student_id', 'level']))
                <a href="{{ route('dashboard.face-samples.index') }}" class="p-2 text-slate-500 hover:text-rose-600 bg-slate-100 rounded-xl text-xs" title="إعادة ضبط">
                    <i class="fa-solid fa-rotate-left"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- 4. شبكة عرض بطاقات الوجوه (Face Gallery Grid) -->
    @if($samples->count() > 0)
        @php
            $fsUser = auth()->user();
            $canViewStudent = $fsUser->can('students.view');
            $canViewDept = $fsUser->can('departments.view');
            $canViewStage = $fsUser->can('stages.view');
            $canDeleteSample = $fsUser->can('face_samples.delete');
        @endphp
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
            @foreach($samples as $sample)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden hover:shadow-md transition group flex flex-col justify-between">
                    <div>
                        <!-- صورة الوجه الملتقطة + شارة المسافة -->
                        <div class="relative h-48 bg-slate-900 overflow-hidden">
                            @if($sample->student && $canViewStudent)
                                <a href="{{ route('dashboard.students.show', $sample->student->id) }}"
                                   title="عرض ملف الطالب"
                                   class="block w-full h-full">
                                    <img src="{{ route('dashboard.face-samples.image', $sample->id) }}"
                                         alt="Face Sample #{{ $sample->id }}"
                                         class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                                </a>
                            @else
                                <img src="{{ route('dashboard.face-samples.image', $sample->id) }}"
                                     alt="Face Sample #{{ $sample->id }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                            @endif

                            <!-- شارة المستوى (قريب / متوسط / بعيد) -->
                            <div class="absolute top-3 right-3">
                                @if($sample->level === 'near')
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-emerald-500/90 text-white backdrop-blur-sm shadow-sm">
                                        قريب (Near)
                                    </span>
                                @elseif($sample->level === 'medium')
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-sky-500/90 text-white backdrop-blur-sm shadow-sm">
                                        متوسط (Medium)
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-lg text-xs font-extrabold bg-purple-600/90 text-white backdrop-blur-sm shadow-sm">
                                        بعيد (Far)
                                    </span>
                                @endif
                            </div>

                            <!-- حجم الوجه بالبكسل -->
                            <div class="absolute bottom-2 left-2 px-2 py-0.5 rounded bg-slate-950/75 text-slate-200 font-mono text-[11px]">
                                {{ $sample->face_width }}px
                            </div>
                        </div>

                        <!-- بيانات الطالب المرتبط بالبصمة -->
                        <div class="p-4">
                            @if($sample->student)
                                <div class="flex items-center justify-between">
                                    @if($canViewStudent)
                                        <a href="{{ route('dashboard.students.show', $sample->student->id) }}"
                                           title="عرض ملف الطالب"
                                           class="font-extrabold text-slate-800 hover:text-indigo-600 hover:underline transition text-sm truncate">
                                            {{ $sample->student->name }}
                                        </a>
                                    @else
                                        <span class="font-extrabold text-slate-800 text-sm truncate">
                                            {{ $sample->student->name }}
                                        </span>
                                    @endif
                                    <span class="text-xs font-mono text-slate-400">#{{ $sample->student->id }}</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    @if($sample->student->department && $canViewDept)
                                        <a href="{{ route('dashboard.departments.show', $sample->student->department->id) }}"
                                           title="عرض تفاصيل القسم"
                                           class="hover:text-indigo-600 hover:underline transition">
                                            {{ $sample->student->department->name }}
                                        </a>
                                    @else
                                        <span>{{ $sample->student->department?->name ?? 'بدون قسم' }}</span>
                                    @endif
                                    —
                                    @if($sample->student->stage && $canViewStage)
                                        <a href="{{ route('dashboard.stages.show', $sample->student->stage->id) }}"
                                           title="عرض تفاصيل المرحلة"
                                           class="hover:text-indigo-600 hover:underline transition">
                                            {{ $sample->student->stage->name }}
                                        </a>
                                    @else
                                        <span>{{ $sample->student->stage?->name ?? 'بدون مرحلة' }}</span>
                                    @endif
                                </p>
                            @else
                                <p class="text-sm font-bold text-rose-500">طالب محذوف</p>
                            @endif
                        </div>
                    </div>

                    <!-- ذيل البطاقة: تاريخ الالتقاط + زر حذف البصمة -->
                    <div class="px-4 py-3 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs">
                        <span class="text-slate-400 font-mono text-[11px]">
                            <i class="fa-regular fa-clock ml-1"></i>
                            {{ $sample->created_at ? $sample->created_at->format('Y-m-d H:i') : '—' }}
                        </span>

                        @if($canDeleteSample)
                            <form action="{{ route('dashboard.face-samples.destroy', $sample->id) }}" method="POST"
                                  onsubmit="return confirm('هل أنت متأكد من حذف هذه البصمة؟');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-slate-400 hover:text-rose-600 font-bold flex items-center gap-1 transition" title="حذف العينة المشوشة">
                                    <i class="fa-solid fa-trash-can"></i>
                                    <span>حذف</span>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        @if($samples->hasPages())
            <div class="p-4 bg-white rounded-2xl border border-slate-200">
                {{ $samples->links() }}
            </div>
        @endif
    @else
        <!-- حالة عدم وجود بصمات -->
        <div class="bg-white rounded-2xl border border-slate-200 p-16 text-center">
            <div class="max-w-sm mx-auto">
                <div class="w-16 h-16 bg-slate-100 text-slate-400 rounded-2xl flex items-center justify-center text-3xl mx-auto mb-4">
                    <i class="fa-solid fa-camera-rotate"></i>
                </div>
                <h4 class="text-base font-bold text-slate-700">لا توجد بصمات وجوه مسجلة حالياً</h4>
                <p class="text-xs text-slate-400 mt-1 leading-relaxed">
                    بمجرد تشغيل كاميرا الذكاء الاصطناعي (`python main.py`)، سيقوم النظام بالتقاط وجوه الطلاب في المستويات الثلاثة (قريب، متوسط، بعيد) وعرضها هنا تلقائياً.
                </p>
            </div>
        </div>
    @endif

</div>
@endsection