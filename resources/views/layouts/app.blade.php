<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Training Subsidy Management System') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 antialiased">
    <div class="min-h-screen">
        @auth
            <header class="border-b border-slate-200 bg-white shadow-sm">
                <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                    <a href="{{ route('dashboard') }}" class="text-lg font-bold tracking-tight text-indigo-700">
                        Training Subsidy / 培訓津貼
                    </a>
                    <nav class="flex flex-wrap items-center gap-2 text-sm">
                        <a href="{{ route('dashboard') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Dashboard / 控制台</a>
                        <a href="{{ route('applications.index') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">My applications / 我的申請</a>
                        <a href="{{ route('applications.create') }}" class="rounded-lg bg-indigo-600 px-3 py-2 font-semibold text-white hover:bg-indigo-700">New application / 新申請</a>
                        @if(auth()->user()->isAdmin() || auth()->user()->isHr())
                            <a href="{{ route('approvals.queue') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Approval queue / 審批隊列</a>
                            <a href="{{ route('admin.policies') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Policies / 政策</a>
                        @elseif(auth()->user()->approvalSteps()->where('status', \App\Enums\ApprovalStepStatus::PENDING)->exists())
                            <a href="{{ route('approvals.queue') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Approval queue / 審批隊列</a>
                        @endif
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.users') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Admin / 管理</a>
                        @endif
                    </nav>
                    <div class="flex items-center gap-3 text-sm">
                        <span class="text-slate-600">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('locale.switch') }}" class="flex items-center gap-1">
                            @csrf
                            <select name="locale" onchange="this.form.submit()" class="rounded border-slate-300 py-1 text-xs">
                                @foreach(config('subsidy.locales') as $locale => $label)
                                    <option value="{{ $locale }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </form>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="rounded-lg px-3 py-2 text-rose-700 hover:bg-rose-50">Sign out / 登出</button>
                        </form>
                    </div>
                </div>
            </header>
        @endauth

        <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-rose-800">{{ session('error') }}</div>
            @endif
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
