@extends('layouts.dashboard')

@section('title', 'إدارة القاعات والكاميرات')
@section('page_title', 'إدارة القاعات الدراسية وكاميرات البث')
@section('breadcrumb', 'القاعات والكاميرات')

@section('content')
<div class="space-y-6">

    <!-- بطاقات الإحصائيات -->
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">إجمالي القاعات المجهزة</p>
                <h3 class="text-3xl font-extrabold text-slate-800 mt-1">{{ $stats['total'] }}</h3>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-school"></i>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">القاعات الفعّالة للبث</p>
                <h3 class="text-3xl font-extrabold text-emerald-600 mt-1">{{ $stats['active'] }}</h3>
            </div>
            <div class="w-14 h-14 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                <i class="fa-solid fa-video"></i>
            </div>
        </div>
    </div>

    <!-- شريط البحث وزر الإضافة -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h3 class="text-base font-bold text-slate-800">قاعة الحاضنة والاتصال</h3>
            <p class="text-xs text-slate-500 mt-0.5">ربط القاعات الفيزيائية بروابط كاميرات IP Webcam المرتبطة بها</p>
        </div>

        <div class="flex items-center gap-3">
            <form action="{{ route('dashboard.classrooms.index') }}" method="GET">
                <div class="relative">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="ابحث باسم أو رمز القاعة..."
                           class="w-64 pl-4 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm outline-none">
                    <i class="fa-solid fa-magnifying-glass absolute right-3.5 top-3 text-slate-400 text-xs"></i>
                </div>
            </form>

            @can('classrooms.manage')
                <a href="{{ route('dashboard.classrooms.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-xl shadow-lg shadow-indigo-600/20 transition">
                    <i class="fa-solid fa-plus"></i>
                    <span>إضافة قاعة وكاميرا</span>
                </a>
            @endcan
        </div>
    </div>

    <!-- جدول القاعات -->
    @php
        $canManageClassroom = auth()->user()->can('classrooms.manage');
        $classroomsColspan = $canManageClassroom ? 6 : 5;
    @endphp
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50/80 text-slate-500 text-xs uppercase border-b border-slate-200">
                        <th class="py-4 px-6 font-bold">اسم القاعة والرمز</th>
                        <th class="py-4 px-6 font-bold">رابط البث (Camera URL)</th>
                        <th class="py-4 px-6 font-bold">السعة الاستيعابية</th>
                        <th class="py-4 px-6 font-bold">المحاضرات المرتبطة</th>
                        <th class="py-4 px-6 font-bold">الحالة</th>
                        @if($canManageClassroom)
                            <th class="py-4 px-6 font-bold text-center">الإجراءات</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($classrooms as $room)
                        <tr class="hover:bg-slate-50/70 transition">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 font-bold flex items-center justify-center">
                                        <i class="fa-solid fa-door-open"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $room->name }}</p>
                                        <span class="text-xs font-mono text-slate-400">{{ $room->code ?: 'بدون رمز' }}</span>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 px-6 font-mono text-xs text-indigo-600">
                                <a href="{{ $room->camera_url }}" target="_blank" class="hover:underline flex items-center gap-1">
                                    <i class="fa-solid fa-video text-rose-500"></i>
                                    {{ $room->camera_url }}
                                </a>
                            </td>

                            <td class="py-4 px-6 text-slate-700 font-medium">
                                {{ $room->capacity ? $room->capacity . ' طالب' : '— غير محدد —' }}
                            </td>

                            <td class="py-4 px-6">
                                <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold">
                                    {{ $room->lectures_count }} محاضرة
                                </span>
                            </td>

                            <td class="py-4 px-6">
                                @if($room->is_active)
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">فعّالة</span>
                                @else
                                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-500">متوقفة</span>
                                @endif
                            </td>

                            @if($canManageClassroom)
                                <td class="py-4 px-6 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <a href="{{ route('dashboard.classrooms.edit', $room->id) }}" class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="تعديل">
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </a>

                                        <form action="{{ route('dashboard.classrooms.destroy', $room->id) }}" method="POST"
                                              onsubmit="return confirm('هل أنت متأكد من حذف هذه القاعة؟');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-2 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition" title="حذف">
                                                <i class="fa-solid fa-trash-can"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $classroomsColspan }}" class="py-16 text-center text-slate-400">
                                <i class="fa-solid fa-school-circle-xmark text-3xl mb-2 block"></i>
                                لا توجد قاعات دراسية مضافة حالياً.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($classrooms->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                {{ $classrooms->links() }}
            </div>
        @endif
    </div>

</div>
@endsection