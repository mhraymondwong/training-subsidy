<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subsidy_applications', function (Blueprint $table) {
            $table->id();
            $table->string('application_number')->unique();
            $table->foreignId('applicant_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('subsidy_policy_id')->constrained('subsidy_policies')->restrictOnDelete();
            $table->unsignedInteger('policy_version');
            $table->json('policy_snapshot');
            $table->foreignId('training_category_id')->nullable()->constrained('training_categories')->nullOnDelete();
            $table->string('training_title');
            $table->string('provider');
            $table->text('objectives');
            $table->date('training_start_date');
            $table->date('training_end_date');
            $table->string('delivery_mode');
            $table->string('location')->nullable();
            $table->decimal('requested_amount', 12, 2);
            $table->decimal('eligible_amount', 12, 2)->nullable();
            $table->decimal('approved_amount', 12, 2)->nullable();
            $table->char('currency', 3)->default('HKD');
            $table->string('status')->default('draft');
            $table->unsignedInteger('approval_round')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamp('withdrawn_at')->nullable();
            $table->text('last_decision_comment')->nullable();
            $table->timestamps();
            $table->index(['applicant_id', 'status']);
            $table->index(['status', 'submitted_at']);
            $table->index(['training_start_date', 'training_end_date']);
        });

        Schema::create('subsidy_application_field_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_application_id')->constrained('subsidy_applications')->cascadeOnDelete();
            $table->foreignId('subsidy_policy_field_id')->nullable()->constrained('subsidy_policy_fields')->nullOnDelete();
            $table->string('field_key');
            $table->json('value')->nullable();
            $table->timestamps();
            $table->unique(['subsidy_application_id', 'field_key']);
        });

        Schema::create('subsidy_application_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_application_id')->constrained('subsidy_applications')->cascadeOnDelete();
            $table->foreignId('subsidy_policy_document_id')->nullable()->constrained('subsidy_policy_documents')->nullOnDelete();
            $table->string('document_code');
            $table->string('disk')->default('local');
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->foreignId('uploaded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['subsidy_application_id', 'document_code']);
        });

        Schema::create('subsidy_approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_application_id')->constrained('subsidy_applications')->cascadeOnDelete();
            $table->unsignedInteger('approval_round');
            $table->string('level');
            $table->unsignedTinyInteger('step_order');
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('approver_name');
            $table->string('approver_email');
            $table->string('status')->default('waiting');
            $table->text('comment')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
            $table->unique(['subsidy_application_id', 'approval_round', 'step_order']);
            $table->index(['approver_id', 'status']);
        });

        Schema::create('application_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subsidy_application_id')->constrained('subsidy_applications')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->text('comment')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subsidy_application_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_status_histories');
        Schema::dropIfExists('subsidy_approval_steps');
        Schema::dropIfExists('subsidy_application_attachments');
        Schema::dropIfExists('subsidy_application_field_values');
        Schema::dropIfExists('subsidy_applications');
    }
};
