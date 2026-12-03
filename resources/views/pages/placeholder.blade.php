@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="glass-card card-hover p-8 text-center">
        <span class="inline-flex items-center rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 border border-blue-200/70">
            Tahap Berikutnya
        </span>
        <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
        <p class="mt-2 text-sm text-slate-600 max-w-md mx-auto">
            {{ $description }}
        </p>
    </div>
@endsection
