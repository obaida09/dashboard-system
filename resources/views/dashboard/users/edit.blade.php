@extends('layouts.dashboard')

@section('title', 'تعديل مستخدم: ' . $user->name)
@section('page_title', 'تعديل بيانات وصلاحيات: ' . $user->name)
@section('breadcrumb', 'تعديل مستخدم')

@section('content')
    <form action="{{ route('dashboard.users.update', $user->id) }}" method="POST" class="space-y-6">
        @csrf
        @method('PUT')
        @include('dashboard.users._form')
    </form>
@endsection