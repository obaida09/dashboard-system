@extends('layouts.dashboard')

@section('title', 'إدارة المستخدمين')
@section('page_title', 'إدارة المستخدمين وتوزيع الأدوار')
@section('breadcrumb', 'المستخدمون')

@section('content')
    <div class="space-y-6">
        <!-- شريط العنوان والبحث والفلترة -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-bold text-slate-800">قائمة حسابات النظام</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    إجمالي المستخدمين: <span id="users-count" class="font-bold text-slate-700">{{ $users->total() }}</span>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('dashboard.users.index') }}" method="GET" class="flex flex-wrap items-center gap-2">
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="بحث بالاسم أو البريد..."
                        class="w-48 px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:border-indigo-500">

                    <select name="role" onchange="this.form.submit()"
                        class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none">
                        <option value="">جميع الأدوار</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->name }}" @selected(request('role') === $role->name)>
                                {{ $roleLabels[$role->name] ?? $role->name }}
                            </option>
                        @endforeach
                    </select>

                    @if(auth()->user()->isAdmin())
                        <select name="department_id" onchange="this.form.submit()"
                            class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-bold outline-none">
                            <option value="">جميع الأقسام</option>
                            @foreach($departments as $dept)
                                <option value="{{ $dept->id }}" @selected((string) request('department_id') === (string) $dept->id)>
                                    {{ $dept->name }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                </form>

                @can('users.create')
                    <a href="{{ route('dashboard.users.create') }}"
                        class="px-4 py-2 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-2">
                        <i class="fa-solid fa-user-plus"></i> إضافة مستخدم
                    </a>
                @endcan
            </div>
        </div>

        <!-- جدول المستخدمين -->
        @php
            $actor = auth()->user();
            $canEditUser = $actor->can('users.edit');
            $canDeleteUser = $actor->can('users.delete');
            $canViewDept = $actor->can('departments.view');
            $canManageRoles = $actor->can('roles.manage');
            $usersColspan = ($canEditUser || $canDeleteUser) ? 5 : 4;
        @endphp
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-right border-collapse">
                    <thead>
                        <tr class="bg-slate-50 text-slate-500 text-xs border-b border-slate-200">
                            <th class="py-3.5 px-5 font-bold">المستخدم</th>
                            <th class="py-3.5 px-5 font-bold">الدور الوظيفي</th>
                            <th class="py-3.5 px-5 font-bold">القسم / المواد</th>
                            <th class="py-3.5 px-5 font-bold text-center">الحالة</th>
                            @if($canEditUser || $canDeleteUser)
                                <th class="py-3.5 px-5 font-bold text-center">الإجراءات</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-sm">
                        @forelse($users as $user)
                            @php
                                $roleModel = $user->roles->first();
                                $roleName = $roleModel?->name ?? $user->role ?? '—';
                                $roleLabel = $roleLabels[$roleName] ?? $roleName;
                                $isSelf = $user->id === auth()->id();
                                $roleBadgeClass = match ($roleName) {
                                    'admin' => 'bg-rose-50 text-rose-700 border border-rose-200',
                                    'coordinator' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
                                    'lecturer' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    default => 'bg-amber-50 text-amber-700 border border-amber-200',
                                };
                            @endphp
                            <tr class="hover:bg-slate-50/70 transition">
                                <td class="py-3.5 px-5">
                                    <div class="font-bold text-slate-800">
                                        @if($canEditUser)
                                            <a href="{{ route('dashboard.users.edit', $user->id) }}"
                                               title="تعديل بيانات المستخدم"
                                               class="hover:text-indigo-600 hover:underline transition">
                                                {{ $user->name }}
                                            </a>
                                        @else
                                            <span>{{ $user->name }}</span>
                                        @endif
                                        @if($isSelf)
                                            <span class="mr-1 px-2 py-0.5 text-[10px] rounded-full bg-slate-100 text-slate-600">أنت</span>
                                        @endif
                                    </div>
                                    <div class="text-xs text-slate-500 font-mono mt-0.5">{{ $user->email }}</div>
                                </td>

                                <td class="py-3.5 px-5">
                                    @if($roleModel && $canManageRoles)
                                        <a href="{{ route('dashboard.roles.edit', $roleModel->id) }}"
                                           title="تعديل صلاحيات الدور"
                                           class="inline-block px-2.5 py-1 rounded-full text-xs font-bold {{ $roleBadgeClass }} hover:opacity-85 hover:ring-2 hover:ring-indigo-300/60 transition cursor-pointer">
                                            {{ $roleLabel }}
                                        </a>
                                    @else
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold {{ $roleBadgeClass }}">{{ $roleLabel }}</span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-xs">
                                    @if($user->department && $canViewDept)
                                        <a href="{{ route('dashboard.departments.show', $user->department->id) }}"
                                           title="عرض تفاصيل القسم"
                                           class="font-bold text-slate-700 hover:text-indigo-600 hover:underline transition inline-block">
                                            {{ $user->department->name }}
                                        </a>
                                    @else
                                        <div class="font-bold text-slate-700">{{ $user->department?->name ?? 'على مستوى الكلية' }}</div>
                                    @endif
                                    @if($roleName === 'lecturer')
                                        <div class="text-slate-500 mt-0.5">المواد المسندة: {{ $user->subjects_count }}</div>
                                    @endif
                                </td>

                                <td class="py-3.5 px-5 text-center">
                                    @if($isSelf)
                                        <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">نشط</span>
                                    @else
                                        @if($canEditUser)
                                            <button type="button"
                                                class="js-toggle-active px-3 py-1 rounded-full text-xs font-bold border transition cursor-pointer {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-slate-100 text-slate-500 border-slate-200 hover:bg-slate-200' }}"
                                                data-url="{{ route('dashboard.users.toggle-status', $user->id) }}"
                                                title="انقر لتغيير حالة الحساب">
                                                {{ $user->is_active ? 'نشط' : 'معطّل' }}
                                            </button>
                                        @else
                                            <span class="px-3 py-1 rounded-full text-xs font-bold border {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }}">
                                                {{ $user->is_active ? 'نشط' : 'معطّل' }}
                                            </span>
                                        @endif
                                    @endif
                                </td>

                                @if($canEditUser || $canDeleteUser)
                                    <td class="py-3.5 px-5 text-center">
                                        <div class="inline-flex items-center gap-3">
                                            @if($canEditUser)
                                                <a href="{{ route('dashboard.users.edit', $user->id) }}"
                                                    class="text-indigo-600 hover:text-indigo-800 text-xs font-bold" title="تعديل">
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </a>
                                            @endif

                                            @if($canDeleteUser)
                                                @unless($isSelf)
                                                    <form action="{{ route('dashboard.users.destroy', $user->id) }}"
                                                        method="POST"
                                                        class="js-ajax-delete inline-block"
                                                        data-item-name="المستخدم {{ $user->name }}"
                                                        data-counter="#users-count"
                                                        data-empty-text="لا يوجد مستخدمون مطابقون للبحث.">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="text-rose-500 hover:text-rose-700" title="حذف المستخدم">
                                                            <i class="fa-solid fa-trash"></i>
                                                        </button>
                                                    </form>
                                                @endunless
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $usersColspan }}" class="py-10 text-center text-slate-400">لا يوجد مستخدمون لعرضهم.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($users->hasPages())
                <div class="p-4 border-t border-slate-100">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection