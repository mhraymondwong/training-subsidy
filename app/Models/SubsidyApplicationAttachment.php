<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubsidyApplicationAttachment extends Model
{
    use HasFactory;

    protected $fillable = [
        'subsidy_application_id',
        'subsidy_policy_document_id',
        'document_code',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(SubsidyApplication::class, 'subsidy_application_id');
    }

    public function policyDocument(): BelongsTo
    {
        return $this->belongsTo(SubsidyPolicyDocument::class, 'subsidy_policy_document_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
