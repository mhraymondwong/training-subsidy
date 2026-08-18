<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('applications.index') }}" class="text-sm font-medium text-indigo-600">← Applications / 申請</a>
            <h1 class="mt-3 text-3xl font-bold">{{ $application->application_number }}</h1>
            <p class="mt-2 text-slate-600">{{ $application->training_title }} · {{ $application->applicant->name }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($application->isEditable())
                <a href="{{ route('applications.edit', $application) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 font-semibold text-slate-700 hover:bg-slate-50">Edit / 編輯</a>
            @endif
            @can('withdraw', $application)
                <button wire:click="withdraw" wire:confirm="Withdraw this application? / 確定撤回申請？" class="rounded-lg border border-rose-300 bg-white px-4 py-2 font-semibold text-rose-700 hover:bg-rose-50">Withdraw / 撤回</button>
            @endcan
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="space-y-6 lg:col-span-2">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <div class="flex items-start justify-between gap-4">
                    <h2 class="text-lg font-semibold">Application details / 申請詳情</h2>
                    <span class="rounded-full bg-indigo-50 px-3 py-1 text-sm font-medium text-indigo-700">{{ $application->status->label() }}</span>
                </div>
                <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Policy / 政策</dt><dd class="mt-1 font-medium">{{ $application->policy->name_en }} / {{ $application->policy->name_zh }} (v{{ $application->policy_version }})</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Category / 類別</dt><dd class="mt-1">{{ $application->trainingCategory?->name_en }} / {{ $application->trainingCategory?->name_zh }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Provider / 機構</dt><dd class="mt-1">{{ $application->provider }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Dates / 日期</dt><dd class="mt-1">{{ $application->training_start_date?->format('Y-m-d') }} – {{ $application->training_end_date?->format('Y-m-d') }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Mode / 模式</dt><dd class="mt-1">{{ ucfirst(str_replace('_', ' ', $application->delivery_mode)) }} · {{ $application->location ?: '—' }}</dd></div>
                    <div><dt class="text-xs uppercase tracking-wide text-slate-500">Requested / 申請金額</dt><dd class="mt-1 font-semibold">{{ $application->currency }} {{ number_format((float) $application->requested_amount, 2) }}</dd></div>
                    @if($application->eligible_amount !== null)<div><dt class="text-xs uppercase tracking-wide text-slate-500">Eligible / 可津貼金額</dt><dd class="mt-1 font-semibold text-emerald-700">{{ $application->currency }} {{ number_format((float) $application->eligible_amount, 2) }}</dd></div>@endif
                    @if($application->approved_amount !== null)<div><dt class="text-xs uppercase tracking-wide text-slate-500">Approved / 批准金額</dt><dd class="mt-1 font-semibold text-emerald-700">{{ $application->currency }} {{ number_format((float) $application->approved_amount, 2) }}</dd></div>@endif
                </dl>
                <div class="mt-6 border-t border-slate-200 pt-5"><dt class="text-xs uppercase tracking-wide text-slate-500">Objectives / 培訓目的</dt><dd class="mt-2 whitespace-pre-line text-slate-700">{{ $application->objectives }}</dd></div>
            </div>

            @if($application->fieldValues->isNotEmpty())
                <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                    <h2 class="text-lg font-semibold">Policy-specific information / 政策特定資料</h2>
                    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
                        @foreach($application->fieldValues as $value)
                            <div><dt class="text-xs uppercase tracking-wide text-slate-500">{{ $value->field?->label_en }} / {{ $value->field?->label_zh }}</dt><dd class="mt-1 whitespace-pre-line">{{ is_array($value->value) ? json_encode($value->value) : $value->value }}</dd></div>
                        @endforeach
                    </dl>
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-semibold">Approval history / 審批歷史</h2>
                <div class="mt-5 space-y-4">
                    @foreach($application->approvalSteps->groupBy('approval_round') as $round => $steps)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <h3 class="font-medium">Round {{ $round }} / 第 {{ $round }} 輪</h3>
                            <div class="mt-3 space-y-3">
                                @foreach($steps as $step)
                                    <div class="flex flex-wrap items-start justify-between gap-3 border-t border-slate-100 pt-3 first:border-0 first:pt-0">
                                        <div><p class="font-medium">{{ $step->level->label() }}</p><p class="text-sm text-slate-500">{{ $step->approver_name }} · {{ $step->approver_email }}</p></div>
                                        <div class="text-right"><p class="text-sm font-medium">{{ $step->status->label() }}</p>@if($step->acted_at)<p class="text-xs text-slate-500">{{ $step->acted_at->format('Y-m-d H:i') }}</p>@endif</div>
                                        @if($step->comment)<p class="w-full rounded bg-slate-50 p-2 text-sm text-slate-700">{{ $step->comment }}</p>@endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        <aside class="space-y-6">
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-semibold">Documents / 文件</h2>
                <div class="mt-4 space-y-3">
                    @forelse($application->attachments as $attachment)
                        <a href="{{ route('attachments.download', $attachment) }}" class="block rounded-lg border border-slate-200 p-3 text-sm hover:border-indigo-300 hover:bg-indigo-50"><p class="font-medium text-indigo-700">{{ $attachment->policyDocument?->label_en ?? $attachment->document_code }}</p><p class="mt-1 truncate text-slate-500">{{ $attachment->original_name }}</p></a>
                    @empty
                        <p class="text-sm text-slate-500">No documents uploaded. / 尚未上載文件。</p>
                    @endforelse
                </div>
            </div>
            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-semibold">Status history / 狀態歷史</h2>
                <div class="mt-4 space-y-4">
                    @foreach($application->statusHistory as $history)
                        <div class="border-l-2 border-indigo-200 pl-3"><p class="text-sm font-medium">{{ $history->to_status }}</p><p class="text-xs text-slate-500">{{ $history->created_at->format('Y-m-d H:i') }} · {{ $history->actor?->name ?? 'System' }}</p>@if($history->comment)<p class="mt-1 text-sm text-slate-600">{{ $history->comment }}</p>@endif</div>
                    @endforeach
                </div>
            </div>
        </aside>
    </div>
</div>
