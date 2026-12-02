@extends('layouts.dashboard')

@section('title', 'تعديل بيانات الطالب')
@section('page_title', 'تحديث بيانات الطالب وتثبيت الهوية')
@section('breadcrumb', 'تعديل طالب')

@section('content')
    <div class="max-w-3xl mx-auto">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div class="flex items-center gap-3">
                    <div
                        class="w-11 h-11 rounded-xl bg-indigo-600 text-white flex items-center justify-center font-bold text-lg">
                        #{{ $student->id }}
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">{{ $student->name }}</h3>
                        @if ($student->is_default)
                            <span class="text-xs text-amber-600 font-semibold">هذا الطالب مسجل باسم افتراضي من نظام الرؤية
                                الحاسوبية</span>
                        @else
                            <span class="text-xs text-emerald-600 font-semibold">طالب معتمد في النظام</span>
                        @endif
                    </div>
                </div>
                <a href="{{ route('dashboard.students.index') }}"
                    class="text-sm text-slate-500 hover:text-slate-800 flex items-center gap-1.5">
                    <i class="fa-solid fa-arrow-right"></i>
                    <span>عودة</span>
                </a>
            </div>

            <form action="{{ route('dashboard.students.update', $student->id) }}" method="POST" class="p-6 space-y-6">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- اسم الطالب الرسمي -->
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">الاسم الثلاثي الرسمي للطالب <span
                                class="text-rose-500">*</span></label>
                        <input type="text" name="name" value="{{ old('name', $student->name) }}" required
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                        <p class="text-xs text-slate-400 mt-1.5">بمجرد استبدال الاسم الافتراضي وحفظ التعديلات، سيتحول الطالب
                            إلى "هوية مثبتة" تلقائياً.</p>
                    </div>

                    <!-- الرقم الجامعي -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">الرقم الجامعي</label>
                        <input type="text" name="university_id"
                            value="{{ old('university_id', $student->university_id) }}"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm font-mono focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                    </div>

                    <!-- نوع الدراسة -->
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">نوع الدراسة</label>
                        <select name="study_type"
                            class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="morning"
                                {{ old('study_type', $student->study_type) == 'morning' ? 'selected' : '' }}>دراسة صباحية
                            </option>
                            <option value="evening"
                                {{ old('study_type', $student->study_type) == 'evening' ? 'selected' : '' }}>دراسة مسائية
                            </option>
                        </select>
                    </div>

                    <!-- القسم العلمي -->
                    <!-- القسم العلمي والمرحلة الدراسية المرتبطة ديناميكياً -->
                    <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-2 gap-6" x-data="{
                        departmentId: '{{ old('department_id', $student->department_id ?? '') }}',
                        stageId: '{{ old('stage_id', $student->stage_id ?? '') }}',
                        allStages: [
                            @foreach ($stages as $stg)
                 { id: '{{ $stg->id }}', name: '{{ $stg->name }} {{ $stg->group_name ? "({$stg->group_name})" : '' }}', deptId: '{{ $stg->department_id }}' }, @endforeach
                        ],
                        get filteredStages() {
                            if (!this.departmentId) return [];
                            // يرجع المراحل الخاصة بالقسم المختار فقط، أو المراحل العامة (التي deptId فيها فارغ)
                            return this.allStages.filter(s => s.deptId == this.departmentId || s.deptId == '');
                        }
                    }">

                        <!-- 1. القسم العلمي -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">القسم العلمي <span
                                    class="text-rose-500">*</span></label>
                            <select name="department_id" x-model="departmentId" @change="stageId = ''" required
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none">
                                <option value="">— اختر القسم العلمي —</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 2. المرحلة الدراسية (تتصفح وتتحدث تلقائياً حسب القسم المختار) -->
                        <div>
                            <label class="block text-sm font-bold text-slate-700 mb-2">المرحلة الدراسية <span
                                    class="text-rose-500">*</span></label>
                            <select name="stage_id" x-model="stageId" required :disabled="!departmentId"
                                class="w-full px-4 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-sm focus:bg-white focus:ring-2 focus:ring-indigo-500 outline-none disabled:opacity-50">
                                <option value="">— اختر القسم أولاً —</option>
                                <template x-for="stg in filteredStages" :key="stg.id">
                                    <option :value="stg.id" x-text="stg.name" :selected="stg.id == stageId"></option>
                                </template>
                            </select>
                            <p class="text-[11px] text-slate-400 mt-1">يتم عرض المراحل الخاصة بالقسم المختار حصراً.</p>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <a href="{{ route('dashboard.students.index') }}"
                        class="px-5 py-2.5 rounded-xl border border-slate-300 text-slate-600 text-sm font-bold hover:bg-slate-50">
                        إلغاء
                    </a>
                    <button type="submit"
                        class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-bold shadow-lg shadow-emerald-600/20 transition">
                        <i class="fa-solid fa-check-double ml-1.5"></i> تحديث وتثبيت الهوية
                    </button>
                </div>
            </form>

        </div>



        <!-- قسم عينات بصمات الوجوه الخاصة بهذا الطالب -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mt-6">
            <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
                <div>
                    <h3 class="text-base font-bold text-slate-800">عينات وبصمات الوجوه الملتقطة للطالب</h3>
                    <p class="text-xs text-slate-500 mt-0.5">الصور التي التقطتها كاميرا الذكاء الاصطناعي لتحديث ودعم هويته
                    </p>
                </div>
                <span class="px-3 py-1 bg-indigo-50 text-indigo-700 rounded-lg text-xs font-bold">
                    {{ $student->faceSamples->count() }} عينة مسجلة
                </span>
            </div>

            <div class="p-6">
                @if ($student->faceSamples->count() > 0)
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                        @foreach ($student->faceSamples as $sample)
                            <div
                                class="bg-slate-900 rounded-xl overflow-hidden border border-slate-200 shadow-sm relative group flex flex-col justify-between">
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
                                </div>

                                <!-- معلومات وتاريخ العينة -->
                                <div
                                    class="p-2.5 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-[11px]">
                                    <span class="text-slate-500 font-mono">
                                        {{ $sample->created_at ? $sample->created_at->format('m-d H:i') : '—' }}
                                    </span>

                                    <!-- زر حذف عينة محددة -->
                                    @can('face_samples.delete')
                                        <form action="{{ route('dashboard.face-samples.destroy', $sample->id) }}"
                                            method="POST" onsubmit="return confirm('هل أنت متأكد من حذف هذه العينة؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                class="text-rose-500 hover:text-rose-700 font-bold transition"
                                                title="حذف العينة">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-8 text-slate-400 text-xs">
                        <i class="fa-regular fa-image text-3xl mb-2 block"></i>
                        لا توجد صور أو عينات وجوه مسجلة لهذا الطالب حتى الآن.
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
