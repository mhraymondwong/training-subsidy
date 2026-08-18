<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subsidy_policies', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->unsignedInteger('version')->default(1);
            $table->string('name_en');
            $table->string('name_zh');
            $table->text('description_en')->nullable();
            $table->text('description_zh')->nullable();
            $table->string('status')->default('draft');
            $table->char('currency', 3)->default('HKD');
            $table->decimal('maximum_per_application', 12, 2)->nullable();
            $table->decimal('reimbursement_percentage', 5, 2)->default(100);
            $table->decimal('annual_limit', 12, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->json('eligibility_rules')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['code', 'version']);
            $table->index(['status', 'effective_from', 'effective_to']);
        });

        Schema::create('subsidy_policy_fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_policy_id')->constrained('subsidy_policies')->cascadeOnDelete();
            $table->string('field_key');
            $table->string('label_en');
            $table->string('label_zh');
            $table->text('help_text_en')->nullable();
            $table->text('help_text_zh')->nullable();
            $table->string('field_type')->default('text');
            $table->json('options')->nullable();
            $table->json('validation_rules')->nullable();
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['subsidy_policy_id', 'field_key']);
        });

        Schema::create('subsidy_policy_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_policy_id')->constrained('subsidy_policies')->cascadeOnDelete();
            $table->string('document_code');
            $table->string('label_en');
            $table->string('label_zh');
            $table->json('allowed_mimes')->nullable();
            $table->unsignedInteger('max_size_kb')->default(10240);
            $table->boolean('is_required')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['subsidy_policy_id', 'document_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subsidy_policy_documents');
        Schema::dropIfExists('subsidy_policy_fields');
        Schema::dropIfExists('subsidy_policies');
    }
};
