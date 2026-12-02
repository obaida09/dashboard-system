@extends('layouts.dashboard')

@section('title', 'الأدوار والصلاحيات')
@section('page_title', 'إدارة الأدوار والصلاحيات')
@section('breadcrumb', 'الأدوار والصلاحيات')

@section('content')
    <div class="space-y-6">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">قائمة الأدوار الوظيفية</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    إجمالي الأدوار: <span id="roles-count" class="font-bold text-slate-700">{{ $roles->count() }}</span>
                </p>
            </div>
            @can('roles.manage')
                <a href="{{ route('dashboard.roles.create') }}"
                    class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-2">
                    <i class="fa-solid fa-plus"></i> إضافة دور جديد
                </a>
            @endcan
        </div>

        @php
            $canManageRoles = auth()->user()->can('roles.manage');
            $rolesColspan = $canManageRoles ? 5 : 4;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs border-b border-slate-200">
                            <th class="py-3.5 px-6 font-bold">#</th>
                            <th class="py-3.5 px-6 font-bold">اسم الدور</th>
                            <th class="py-3.5 px-6 font-bold">عدد الصلاحيات</th>
                            <th class="py-3.5 px-6 font-bold">عدد المستخدمين</th>
                            @if($canManageRoles)
                                <th class="py-3.5 px-6 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($roles as $role)
                            @php $isProtected = in_array($role->name, $protectedRoles, true); @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-500">#{{ $role->id }}</td>
                                <td class="py-3.5 px-6 font-bold text-slate-800">
                                    @if($canManageRoles)
                                        <a href="{{ route('dashboard.roles.edit', $role->id) }}"
                                           title="تعديل صلاحيات الدور"
                                           class="font-mono hover:text-indigo-600 hover:underline transition">
                                            {{ $role->name }}
                                        </a>
                                    @else
                                        <span class="font-mono">{{ $role->name }}</span>
                                    @endif
                                    @if($isProtected)
                                        <span class="mr-2 px-2 py-0.5 text-[10px] rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            أساسي
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-700">{{ $role->permissions_count }}</td>
                                <td class="py-3.5 px-6 font-mono text-xs text-slate-700">{{ $role->users_count }}</td>
                                @if($canManageRoles)
                                    <td class="py-3.5 px-6 text-center">
                                        <div class="inline-flex items-center gap-3">
                                            <a href="{{ route('dashboard.roles.edit', $role->id) }}"
                                                class="text-indigo-600 hover:text-indigo-800 text-xs font-bold"
                                                title="تعديل الصلاحيات">
                                                <i class="fa-solid fa-key"></i> صلاحيات
                                            </a>

                                            @unless($isProtected)
                                                <form action="{{ route('dashboard.roles.destroy', $role->id) }}"
                                                    method="POST"
                                                    class="js-ajax-delete inline-block"
                                                    data-item-name="الدور {{ $role->name }}"
                                                    data-counter="#roles-count"
                                                    data-empty-text="لا توجد أدوار مضافة.">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-rose-500 hover:text-rose-700" title="حذف الدور">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $rolesColspan }}" class="py-10 text-center text-slate-400">لا توجد أدوار مسجلة.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection