@extends('layouts.dashboard')

@section('title', 'ملف الطالب: ' . $student->name)
@section('page_title', 'الملف الأكاديمي الشامل للطالب')
@section('breadcrumb', 'ملف الطالب')

@section('content')
    <div class="space-y-6">

        <!-- 1. بطاقة الهوية الأكاديمية العلوية -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div
                class="p-6 md:p-8 bg-gradient-to-l from-slate-900 via-indigo-950 to-slate-900 text-white flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="flex items-center gap-4">
                    <div
                        class="w-20 h-20 rounded-2xl bg-indigo-600/30 border border-indigo-400/30 flex items-center justify-center text-3xl font-extrabold text-indigo-300 shrink-0 shadow-inner">
                        {{ mb_substr($student->name, 0, 1) }}
                    </div>
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-xl md:text-2xl font-extrabold">{{ $student->name }}</h2>
                            @if ($student->is_default)
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-400/30">
                                    <span
                                        class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-ping inline-block ml-1"></span>
                                    اسم افتراضي (جديد)
                                </span>
                            @else
                                <span
                                    class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    <i class="fa-solid fa-check text-[10px] ml-1"></i> هوية معتمدة
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-slate-300 mt-2 font-mono">
                            الرقم الجامعي: <span
                                class="text-indigo-300 font-bold">{{ $student->university_id ?: 'غير محدد' }}</span>
                            — المعرف في النظام: <span class="text-slate-400">#{{ $student->id }}</span>
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    @can('students.edit')
                        <a href="{{ route('dashboard.students.edit', $student->id) }}"
                            class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                            <i class="fa-solid fa-pen-to-square"></i> تعديل البيانات
                        </a>
                    @endcan
                    <a href="{{ route('dashboard.students.index') }}"
                        class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-right"></i> عودة للقائمة
                    </a>
                </div>
            </div>

            <!-- تفاصيل إضافية (القسم، المرحلة، الدراسة) -->
            @php
                $canViewDept = auth()->user()->can('departments.view');
                $canViewStage = auth()->user()->can('stages.view');
            @endphp
            <div
                class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x sm:divide-x-reverse divide-slate-100 bg-slate-50/60 text-sm">
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">القسم العلمي</span>
                    @if ($student->department && $canViewDept)
                        <a href="{{ route('dashboard.departments.show', $student->department->id) }}"
                            title="عرض تفاصيل القسم"
                            class="font-bold text-slate-800 mt-1 inline-block hover:text-indigo-600 hover:underline transition">
                            {{ $student->department->name }}
                        </a>
                    @else
                        <span class="font-bold text-slate-800 mt-1 block">
                            {{ $student->department?->name ?? '— غير محدد —' }}
                        </span>
                    @endif
                </div>
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">المرحلة الدراسية</span>
                    @if ($student->stage && $canViewStage)
                        <a href="{{ route('dashboard.stages.show', $student->stage->id) }}"
                            title="عرض تفاصيل المرحلة"
                            class="font-bold text-indigo-600 mt-1 inline-block hover:underline transition">
                            {{ $student->stage->name }}
                        </a>
                    @else
                        <span class="font-bold text-indigo-600 mt-1 block">
                            {{ $student->stage?->name ?? 'المرحلة الأولى' }}
                        </span>
                    @endif
                </div>
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">نوع الدراسة</span>
                    <span class="font-bold text-slate-700 mt-1 block">
                        {{ $student->study_type === 'evening' ? 'دراسة مسائية' : 'دراسة صباحية' }}
                    </span>
                </div>
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">تاريخ التسجيل بالنظام</span>
                    <span class="font-mono text-slate-600 text-xs font-bold mt-1.5 block">
                        {{ $student->created_at ? $student->created_at->format('Y-m-d') : '—' }}
                    </span>
                </div>
            </div>
        </div>
<!-- 2. إحصائيات ومعرض بصمات الوجوه الخاصة بالطالب -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-face-viewfinder text-indigo-600"></i>
                        <span>معرض بصمات وعينات الوجوه (AI Samples)</span>
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">الصور والمتجهات الرياضية الملتقطة بواسطة كاميرات الذكاء
                        الاصطناعي</p>
                </div>

                <!-- إحصائيات سريعة للعينات مع المعرّفات لتحديثها لحظياً -->
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="px-3 py-1 bg-slate-100 text-slate-700 rounded-lg">
                        إجمالي: <span id="samples-count">{{ $sampleStats['total'] }}</span>
                    </span>
                    <span class="px-3 py-1 bg-emerald-50 text-emerald-700 rounded-lg">
                        قريب: <span id="samples-count-near">{{ $sampleStats['near'] }}</span>
                    </span>
                    <span class="px-3 py-1 bg-sky-50 text-sky-700 rounded-lg">
                        متوسط: <span id="samples-count-medium">{{ $sampleStats['medium'] }}</span>
                    </span>
                    <span class="px-3 py-1 bg-purple-50 text-purple-700 rounded-lg">
                        بعيد: <span id="samples-count-far">{{ $sampleStats['far'] }}</span>
                    </span>
                </div>
            </div>

            <div class="p-6">
                @if ($student->faceSamples->count() > 0)
                    <div id="samples-grid" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                        @foreach ($student->faceSamples as $sample)
                            <div
                                class="js-sample-card bg-slate-900 rounded-xl overflow-hidden border border-slate-200 shadow-sm relative group flex flex-col justify-between">
                                <!-- صورة الوجه -->
                                <div class="relative h-36 bg-black overflow-hidden">
                                    <img src="{{ route('dashboard.face-samples.image', $sample->id) }}"
                                        alt="Face #{{ $sample->id }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-300">

                                    <!-- شارة مستوى المسافة -->
                                    <div class="absolute top-2 right-2">
                                        @if ($sample->level === 'near')
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500 text-white">قريب</span>
                                        @elseif($sample->level === 'medium')
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-500 text-white">متوسط</span>
                                        @else
                                            <span
                                                class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-500 text-white">بعيد</span>
                                        @endif
                                    </div>

                                    <div
                                        class="absolute bottom-1 left-1 px-1.5 py-0.5 rounded bg-black/70 text-slate-200 font-mono text-[10px]">
                                        {{ $sample->face_width }}px
                                    </div>
                                </div>

                                <!-- تاريخ الالتقاط وزر الحذف -->
                                <div
                                    class="p-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-500 font-mono">
                                        {{ $sample->created_at ? $sample->created_at->format('m-d H:i') : '—' }}
                                    </span>

                                    @can('face_samples.delete')
                                        <form action="{{ route('dashboard.face-samples.destroy', $sample->id) }}" method="POST"
                                            class="js-ajax-delete"
                                            data-remove=".js-sample-card"
                                            data-counter="#samples-count, #samples-count-{{ $sample->level }}"
                                            data-list-container="#samples-grid"
                                            data-empty-state="#samples-empty-state"
                                            data-confirm-title="حذف عينة وجه"
                                            data-confirm-message="هل تريد حذف هذه العينة من بصمات الطالب؟">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:text-red-700" title="حذف العينة">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- صندوق الحالة الفارغة موجود دائماً في الصفحة ويظهر تلقائياً عند حذف آخر عينة -->
                <div id="samples-empty-state"
                    class="{{ $student->faceSamples->count() > 0 ? 'hidden' : '' }} text-center py-12 text-slate-400">
                    <i class="fa-regular fa-image text-4xl mb-3 block"></i>
                    <h4 class="text-sm font-bold text-slate-700">لا توجد عينات وجوه مسجلة لهذا الطالب</h4>
                    <p class="text-xs text-slate-400 mt-1">ستظهر صور الوجوه هنا تلقائياً بمجرد رصد الطالب عبر كاميرا
                        الذكاء الاصطناعي.</p>
                </div>
            </div>
        </div>
    </div>
@endsection
