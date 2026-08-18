<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <a href="{{ route('applications.index') }}" class="text-sm font-medium text-indigo-600">← Applications / 申請</a>
        <h1 class="mt-3 text-3xl font-bold">{{ $applicationId ? 'Edit application / 編輯申請' : 'New application / 新申請' }}</h1>
        <p class="mt-2 text-slate-600">Complete the common training details and any policy-specific requirements. / 填寫培訓資料及政策要求的欄位。</p>
    </div>
    <form wire:submit="saveDraft" class="space-y-6">
        <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
            <h2 class="text-lg font-semibold">Policy and training / 政策及培訓</h2>
            <div class="mt-5 grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="subsidyPolicyId" class="mb-1 block text-sm font-medium">Subsidy policy / 津貼政策</label>
                    <select id="subsidyPolicyId" wire:model.live="subsidyPolicyId" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select a policy / 選擇政策</option>
                        @foreach($policies as $policy)
                            <option value="{{ $policy->id }}">{{ $policy->name_en }} / {{ $policy->name_zh }} (v{{ $policy->version }})</option>
                        @endforeach
                    </select>
                    <x-field-error name="subsidyPolicyId" />
                </div>
                <div>
                    <label for="trainingCategoryId" class="mb-1 block text-sm font-medium">Training category / 培訓類別</label>
                    <select id="trainingCategoryId" wire:model="trainingCategoryId" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select a category / 選擇類別</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->name_en }} / {{ $category->name_zh }}</option>
                        @endforeach
                    </select>
                    <x-field-error name="trainingCategoryId" />
                </div>
                <div>
                    <label for="trainingTitle" class="mb-1 block text-sm font-medium">Training title / 培訓名稱</label>
                    <input id="trainingTitle" type="text" wire:model="trainingTitle" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="trainingTitle" />
                </div>
                <div>
                    <label for="provider" class="mb-1 block text-sm font-medium">Provider / 培訓機構</label>
                    <input id="provider" type="text" wire:model="provider" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="provider" />
                </div>
                <div>
                    <label for="trainingStartDate" class="mb-1 block text-sm font-medium">Start date / 開始日期</label>
                    <input id="trainingStartDate" type="date" wire:model="trainingStartDate" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="trainingStartDate" />
                </div>
                <div>
                    <label for="trainingEndDate" class="mb-1 block text-sm font-medium">End date / 完結日期</label>
                    <input id="trainingEndDate" type="date" wire:model="trainingEndDate" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="trainingEndDate" />
                </div>
                <div>
                    <label for="deliveryMode" class="mb-1 block text-sm font-medium">Delivery mode / 培訓模式</label>
                    <select id="deliveryMode" wire:model="deliveryMode" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="in_person">In person / 面授</option>
                        <option value="online">Online / 網上</option>
                        <option value="hybrid">Hybrid / 混合</option>
                    </select>
                </div>
                <div>
                    <label for="location" class="mb-1 block text-sm font-medium">Location / 地點</label>
                    <input id="location" type="text" wire:model="location" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="location" />
                </div>
                <div>
                    <label for="requestedAmount" class="mb-1 block text-sm font-medium">Requested amount (HKD) / 申請金額（港幣）</label>
                    <input id="requestedAmount" type="number" step="0.01" min="0" wire:model="requestedAmount" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                    <x-field-error name="requestedAmount" />
                </div>
                <div class="sm:col-span-2">
                    <label for="objectives" class="mb-1 block text-sm font-medium">Objectives and business justification / 培訓目的及業務理據</label>
                    <textarea id="objectives" rows="5" wire:model="objectives" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                    <x-field-error name="objectives" />
                </div>
            </div>
        </section>

        @if($selectedPolicy && $selectedPolicy->fields->isNotEmpty())
            <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-semibold">Policy-specific information / 政策特定資料</h2>
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    @foreach($selectedPolicy->fields as $field)
                        <div class="{{ $field->field_type?->value === 'textarea' ? 'sm:col-span-2' : '' }}">
                            <label for="field-{{ $field->field_key }}" class="mb-1 block text-sm font-medium">{{ $field->label_en }} / {{ $field->label_zh }} @if($field->is_required)<span class="text-rose-600">*</span>@endif</label>
                            @if($field->field_type?->value === 'textarea')
                                <textarea id="field-{{ $field->field_key }}" rows="4" wire:model="fieldValues.{{ $field->field_key }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                            @elseif($field->field_type?->value === 'select')
                                <select id="field-{{ $field->field_key }}" wire:model="fieldValues.{{ $field->field_key }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Select / 選擇</option>
                                    @foreach($field->options ?? [] as $option => $label)
                                        <option value="{{ $option }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif($field->field_type?->value === 'boolean')
                                <label class="flex items-center gap-2 rounded-lg border border-slate-300 px-3 py-2"><input id="field-{{ $field->field_key }}" type="checkbox" wire:model="fieldValues.{{ $field->field_key }}" class="rounded border-slate-300 text-indigo-600"> Yes / 是</label>
                            @else
                                <input id="field-{{ $field->field_key }}" type="{{ $field->field_type?->value === 'number' ? 'number' : ($field->field_type?->value === 'date' ? 'date' : 'text') }}" wire:model="fieldValues.{{ $field->field_key }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500">
                            @endif
                            @if($field->helpText(app()->getLocale()))<p class="mt-1 text-xs text-slate-500">{{ $field->helpText(app()->getLocale()) }}</p>@endif
                            <x-field-error name="fieldValues.{{ $field->field_key }}" />
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        @if($selectedPolicy && $selectedPolicy->documents->isNotEmpty())
            <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-slate-200">
                <h2 class="text-lg font-semibold">Supporting documents / 證明文件</h2>
                <p class="mt-1 text-sm text-slate-600">Required documents are determined by the policy. / 必須文件由政策決定。</p>
                <div class="mt-5 space-y-4">
                    @foreach($selectedPolicy->documents as $document)
                        <div class="rounded-lg border border-slate-200 p-4">
                            <label for="upload-{{ $document->document_code }}" class="block text-sm font-medium">{{ $document->label_en }} / {{ $document->label_zh }} @if($document->is_required)<span class="text-rose-600">*</span>@endif</label>
                            <input id="upload-{{ $document->document_code }}" type="file" wire:model="uploads.{{ $document->document_code }}" class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:font-medium file:text-indigo-700">
                            <p class="mt-1 text-xs text-slate-500">Allowed: {{ implode(', ', $document->allowed_mimes ?: config('subsidy.attachment_extensions')) }}; max {{ $document->max_size_kb }} KB.</p>
                            <x-field-error name="uploads.{{ $document->document_code }}" />
                            @if($existingAttachments->firstWhere('document_code', $document->document_code))
                                <p class="mt-2 text-xs text-emerald-700">Existing file: {{ $existingAttachments->firstWhere('document_code', $document->document_code)->original_name }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <div class="flex flex-wrap justify-end gap-3">
            <a href="{{ route('applications.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-3 font-semibold text-slate-700 hover:bg-slate-50">Cancel / 取消</a>
            <button type="submit" wire:loading.attr="disabled" class="rounded-lg border border-indigo-600 bg-white px-4 py-3 font-semibold text-indigo-700 hover:bg-indigo-50">Save draft / 儲存草稿</button>
            <button type="button" wire:click="submit" wire:loading.attr="disabled" class="rounded-lg bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Submit for approval / 提交審批</button>
        </div>
    </form>
</div>
