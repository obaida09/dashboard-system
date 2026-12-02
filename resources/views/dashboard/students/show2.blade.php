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
                    <a href="{{ route('dashboard.students.edit', $student->id) }}"
                        class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl shadow-lg shadow-indigo-600/30 transition flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square"></i> تعديل البيانات
                    </a>
                    <a href="{{ route('dashboard.students.index') }}"
                        class="px-3.5 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-bold rounded-xl transition flex items-center gap-1.5">
                        <i class="fa-solid fa-arrow-right"></i> عودة للقائمة
                    </a>
                </div>
            </div>

            <!-- تفاصيل إضافية (القسم، المرحلة، الدراسة) -->
            <div
                class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x sm:divide-x-reverse divide-slate-100 bg-slate-50/60 text-sm">
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">القسم العلمي</span>
                    <span class="font-bold text-slate-800 mt-1 block">
                        {{ $student->department->name ?? '— غير محدد —' }}
                    </span>
                </div>
                <div class="p-4 text-center">
                    <span class="block text-xs text-slate-400 font-medium">المرحلة الدراسية</span>
                    <span class="font-bold text-indigo-600 mt-1 block">
                        {{ $student->stage->name ?? 'المرحلة الأولى' }}
                    </span>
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

                <!-- إحصائيات سريعة للعينات -->
                <div class="flex items-center gap-2 text-xs font-bold">
                    <span class="px-3 py-1 bg-slate-100 text-slate-700 rounded-lg">إجمالي:
                        {{ $sampleStats['total'] }}</span>
                    <span class="px-3 py-1 bg-emerald-50 text-emerald-700 rounded-lg">قريب:
                        {{ $sampleStats['near'] }}</span>
                    <span class="px-3 py-1 bg-sky-50 text-sky-700 rounded-lg">متوسط: {{ $sampleStats['medium'] }}</span>
                    <span class="px-3 py-1 bg-purple-50 text-purple-700 rounded-lg">بعيد: {{ $sampleStats['far'] }}</span>
                </div>
            </div>

            <div class="p-6">
                @if ($student->faceSamples->count() > 0)
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                        @foreach ($student->faceSamples as $sample)
                            <div class="js-sample-card ...">
                                ...
                                <form action="{{ route('dashboard.face-samples.destroy', $sample->id) }}" method="POST"
                                    class="js-ajax-delete" data-remove=".js-sample-card" data-counter="#samples-count"
                                    data-list-container="#samples-grid" data-empty-state="#samples-empty-state"
                                    data-confirm-title="حذف عينة وجه"
                                    data-confirm-message="هل تريد حذف هذه العينة من بصمات الطالب؟">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-500 hover:text-red-700" title="حذف العينة">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-12 text-slate-400">
                        <i class="fa-regular fa-image text-4xl mb-3 block"></i>
                        <h4 class="text-sm font-bold text-slate-700">لا توجد عينات وجوه مسجلة لهذا الطالب</h4>
                        <p class="text-xs text-slate-400 mt-1">ستظهر صور الوجوه هنا تلقائياً بمجرد رصد الطالب عبر كاميرا
                            الذكاء الاصطناعي.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
