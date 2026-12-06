@extends('layouts.app')

@section('title', 'Login Pemilik')

@section('content')
<div class="max-w-md mx-auto py-8">
    <div class="glass-card p-6 sm:p-8 space-y-6">
        <div class="text-center space-y-2">
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-blue-600 text-white shadow-sm shadow-blue-600/30 mx-auto">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </span>
            <h1 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Login Pemilik</h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400">
                Masuk untuk menambah, mengubah, atau menghapus data transaksi, kategori, dan target tabungan.
            </p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-rose-200 bg-rose-50/90 p-3.5 text-xs font-medium text-rose-800 dark:border-rose-800/70 dark:bg-rose-950/60 dark:text-rose-200">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Email Pemilik</label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    placeholder="nama@email.com"
                    required
                    autofocus
                    class="input-field"
                >
            </div>

            <div>
                <label for="password" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">Password</label>
                <input
                    id="password"
                    type="password"
                    name="password"
                    placeholder="&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;"
                    required
                    class="input-field"
                >
            </div>

            <label class="inline-flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300 cursor-pointer">
                <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 dark:border-slate-600 text-blue-600 focus:ring-blue-500">
                <span>Ingat sesi login saya</span>
            </label>

            <button type="submit" class="btn-primary w-full py-2.5">
                Masuk sebagai Pemilik
            </button>
        </form>

        <div class="pt-2 border-t border-blue-100/70 dark:border-slate-800 text-center">
            <a href="{{ route('dashboard') }}" class="text-xs font-medium text-slate-500 hover:text-blue-600 dark:text-slate-400 dark:hover:text-blue-400 transition-colors">
                &larr; Kembali ke mode lihat publik
            </a>
        </div>
    </div>
</div>
@endsection
