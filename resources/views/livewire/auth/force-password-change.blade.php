<div class="mx-auto mt-12 max-w-md">
    <div class="rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-200">
        <h1 class="text-2xl font-bold">Change password / 更改密碼</h1>
        <p class="mt-2 text-sm text-slate-600">A new password is required before continuing. / 繼續前必須更改密碼。</p>
        <form wire:submit="updatePassword" class="mt-6 space-y-5">
            <div>
                <label for="currentPassword" class="mb-1 block text-sm font-medium">Current password / 目前密碼</label>
                <input id="currentPassword" type="password" wire:model="currentPassword" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('currentPassword') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="mb-1 block text-sm font-medium">New password / 新密碼</label>
                <input id="password" type="password" wire:model="password" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                @error('password') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="passwordConfirmation" class="mb-1 block text-sm font-medium">Confirm password / 確認密碼</label>
                <input id="passwordConfirmation" type="password" wire:model="passwordConfirmation" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Update password / 更新密碼</button>
        </form>
    </div>
</div>
