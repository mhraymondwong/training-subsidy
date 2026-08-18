<div class="space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-semibold uppercase tracking-widest text-indigo-600">Training subsidy / 培訓津貼</p>
            <h1 class="mt-2 text-3xl font-bold">Dashboard / 控制台</h1>
            <p class="mt-2 text-slate-600">Track applications and actions that need your attention. / 查看申請及待辦事項。</p>
        </div>
        <a href="{{ route('applications.create') }}" class="rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Start application / 開始申請</a>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
        @foreach([
            ['label' => 'Visible applications / 可見申請', 'value' => $totalApplications, 'color' => 'indigo'],
            ['label' => 'Pending / 待審批', 'value' => $pendingApplications, 'color' => 'amber'],
            ['label' => 'Approved / 已批准', 'value' => $approvedApplications, 'color' => 'emerald'],
            ['label' => 'My drafts / 我的草稿', 'value' => $myDrafts, 'color' => 'slate'],
            ['label' => 'My queue / 我的隊列', 'value' => $approvalCount, 'color' => 'rose'],
        ] as $metric)
            <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-slate-200">
                <p class="text-sm text-slate-500">{{ $metric['label'] }}</p>
                <p class="mt-3 text-3xl font-bold text-{{ $metric['color'] }}-600">{{ $metric['value'] }}</p>
            </div>
        @endforeach
    </div>

    <section class="rounded-xl bg-white shadow-sm ring-1 ring-slate-200">
        <div class="flex items-center justify-between border-b border-slate-200 px-6 py-4">
            <h2 class="font-semibold">Recent applications / 最近申請</h2>
            <a href="{{ route('applications.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">View all / 查看全部</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500">
                    <tr><th class="px-6 py-3">Application / 編號</th><th class="px-6 py-3">Applicant / 申請人</th><th class="px-6 py-3">Policy / 政策</th><th class="px-6 py-3">Status / 狀態</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentApplications as $application)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4"><a class="font-medium text-indigo-600" href="{{ route('applications.show', $application) }}">{{ $application->application_number }}</a></td>
                            <td class="px-6 py-4">{{ $application->applicant->name }}</td>
                            <td class="px-6 py-4">{{ $application->policy->name_en }}</td>
                            <td class="px-6 py-4">{{ $application->status->label() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-10 text-center text-slate-500">No applications yet. / 尚未有申請。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
