<div class="mx-auto mt-12 max-w-md">
    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        <div class="mb-8">
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Internal system / 內部系統</p>
            <h1 class="mt-2 text-2xl font-bold">Sign in / 登入</h1>
            <p class="mt-2 text-sm text-slate-600">Use your company account created by an administrator. / 使用管理員建立的公司帳戶。</p>
        </div>
        <form wire:submit="submit" class="space-y-5">
            <div>
                <label for="email" class="mb-1 block text-sm font-medium">Email / 電郵</label>
                <input id="email" type="email" wire:model="email" autocomplete="username" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">Password / 密碼</label>
                <input id="password" type="password" wire:model="password" autocomplete="current-password" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input type="checkbox" wire:model="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                Remember me / 記住我
            </label>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Sign in / 登入</button>
        </form>
    </div>
</div>
