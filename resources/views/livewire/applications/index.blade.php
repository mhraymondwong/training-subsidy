<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold">Applications / 申請</h1>
            <p class="mt-2 text-slate-600">View applications you submitted or are authorized to review. / 查看您提交或獲授權審批的申請。</p>
        </div>
        <a href="{{ route('applications.create') }}" class="rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">New application / 新申請</a>
    </div>
    <div class="flex items-center gap-3">
        <label for="status" class="text-sm font-medium">Filter / 篩選</label>
        <select id="status" wire:model.live="status" class="rounded-lg border-slate-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            <option value="">All statuses / 全部狀態</option>
            @foreach($statuses as $item)
                <option value="{{ $item->value }}">{{ $item->label() }}</option>
            @endforeach
        </select>
    </div>
    <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-6 py-3">Application / 編號</th><th class="px-6 py-3">Applicant / 申請人</th><th class="px-6 py-3">Training / 培訓</th><th class="px-6 py-3">Amount / 金額</th><th class="px-6 py-3">Status / 狀態</th><th class="px-6 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($applications as $application)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-medium"><a href="{{ route('applications.show', $application) }}" class="text-indigo-600">{{ $application->application_number }}</a></td>
                            <td class="px-6 py-4">{{ $application->applicant->name }}</td>
                            <td class="px-6 py-4"><p>{{ $application->training_title }}</p><p class="text-xs text-slate-500">{{ $application->training_start_date?->format('Y-m-d') }}</p></td>
                            <td class="px-6 py-4">{{ $application->currency }} {{ number_format((float) $application->requested_amount, 2) }}</td>
                            <td class="px-6 py-4">{{ $application->status->label() }}</td>
                            <td class="px-6 py-4 text-right"><a href="{{ $application->isEditable() ? route('applications.edit', $application) : route('applications.show', $application) }}" class="font-medium text-indigo-600 hover:text-indigo-800">Open / 開啟</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-slate-500">No applications found. / 找不到申請。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-6 py-4">{{ $applications->links() }}</div>
    </div>
</div>
