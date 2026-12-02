@extends('layouts.dashboard')

@section('title', 'تعديل الدور: ' . $role->name)
@section('page_title', 'تعديل صلاحيات الدور: ' . $role->name)
@section('breadcrumb', 'تعديل دور')

@section('content')
    <form action="{{ route('dashboard.roles.update', $role->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="max-w-md">
                <label class="block text-xs font-bold text-slate-700 mb-2">اسم الدور</label>
                <input type="text" name="name" value="{{ old('name', $role->name) }}"
                    @disabled($isProtected)
                    class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-mono outline-none disabled:opacity-60">
                @error('name')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @foreach($groupedPermissions as $group)
                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
                    <h3 class="text-sm font-bold text-slate-800 pb-3 mb-3 border-b border-slate-100">
                        {{ $group['title'] }}
                    </h3>
                    <div class="space-y-2.5">
                        @foreach($group['items'] as $perm)
                            @php $checked = in_array($perm['name'], old('permissions', $rolePermissions), true); @endphp
                            <label class="flex items-center gap-2.5 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="permissions[]" value="{{ $perm['name'] }}"
                                    @checked($checked)
                                    class="rounded text-indigo-600 border-slate-300">
                                <span>{{ $perm['label'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <div class="flex items-center justify-end gap-3">
            <a href="{{ route('dashboard.roles.index') }}"
                class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                عودة
            </a>
            <button type="submit"
                class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-500 text-white text-xs font-bold rounded-xl transition">
                حفظ التعديلات
            </button>
        </div>
    </form>
@endsection