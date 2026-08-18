<div class="space-y-6">
    <div>
        <h1 class="text-3xl font-bold">Approval queue / 審批隊列</h1>
        <p class="mt-2 text-slate-600">Review applications currently assigned to you. / 審批目前分配給您的申請。</p>
    </div>
    <div class="space-y-4">
        @forelse($steps as $step)
            <article class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-medium text-indigo-600">{{ $step->level->label() }}</p>
                        <h2 class="mt-1 text-xl font-semibold"><a href="{{ route('applications.show', $step->application) }}" class="hover:text-indigo-700">{{ $step->application->application_number }}</a></h2>
                        <p class="mt-1 text-slate-600">{{ $step->application->applicant->name }} · {{ $step->application->training_title }}</p>
                    </div>
                    <div class="text-right"><p class="font-semibold">{{ $step->application->currency }} {{ number_format((float) $step->application->requested_amount, 2) }}</p><p class="text-sm text-slate-500">Submitted {{ $step->application->submitted_at?->format('Y-m-d H:i') }}</p></div>
                </div>
                <div class="mt-5 grid gap-3 border-t border-slate-100 pt-4 text-sm sm:grid-cols-3">
                    <div><span class="text-slate-500">Policy / 政策</span><p class="font-medium">{{ $step->application->policy->name_en }}</p></div>
                    <div><span class="text-slate-500">Training dates / 日期</span><p class="font-medium">{{ $step->application->training_start_date?->format('Y-m-d') }} – {{ $step->application->training_end_date?->format('Y-m-d') }}</p></div>
                    <div><span class="text-slate-500">Eligible / 可津貼</span><p class="font-medium">{{ $step->application->currency }} {{ number_format((float) $step->application->eligible_amount, 2) }}</p></div>
                </div>
                @if($rejectingStepId === $step->id)
                    <div class="mt-5 rounded-lg border border-rose-200 bg-rose-50 p-4">
                        <label for="rejectionComment" class="mb-1 block text-sm font-medium text-rose-900">Rejection reason / 拒絕原因</label>
                        <textarea id="rejectionComment" wire:model="rejectionComment" rows="4" class="w-full rounded-lg border-rose-300 focus:border-rose-500 focus:ring-rose-500"></textarea>
                        <x-field-error name="rejectionComment" />
                        <div class="mt-3 flex justify-end gap-2"><button wire:click="cancelReject" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-medium">Cancel / 取消</button><button wire:click="reject" class="rounded-lg bg-rose-600 px-3 py-2 text-sm font-semibold text-white hover:bg-rose-700">Confirm rejection / 確認拒絕</button></div>
                    </div>
                @else
                    <div class="mt-5 flex flex-wrap justify-end gap-2"><a href="{{ route('applications.show', $step->application) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">View details / 查看詳情</a><button wire:click="startReject({{ $step->id }})" class="rounded-lg border border-rose-300 bg-white px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Reject / 拒絕</button><button wire:click="approve({{ $step->id }})" wire:confirm="Approve this application? / 確定批准申請？" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Approve / 批准</button></div>
                @endif
            </article>
        @empty
            <div class="rounded-xl bg-white px-6 py-14 text-center shadow-sm ring-1 ring-slate-200"><p class="text-lg font-semibold">Queue is clear / 沒有待辦</p><p class="mt-2 text-slate-500">There are no applications waiting for your decision. / 沒有等待您審批的申請。</p></div>
        @endforelse
    </div>
</div>
