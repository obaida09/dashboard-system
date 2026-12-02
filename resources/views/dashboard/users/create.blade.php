@extends('layouts.dashboard')

@section('title', 'إضافة مستخدم جديد')
@section('page_title', 'إنشاء حساب مستخدم وتحديد دوره')
@section('breadcrumb', 'إضافة مستخدم')

@section('content')
    <form action="{{ route('dashboard.users.store') }}" method="POST" class="space-y-6">
        @csrf
        @include('dashboard.users._form')
    </form>
@endsection