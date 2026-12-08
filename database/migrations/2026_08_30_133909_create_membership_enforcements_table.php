<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('membership_enforcements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->foreignId('admin_id')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('superseded_enforcement_id')
                ->nullable()
                ->constrained('membership_enforcements')
                ->nullOnDelete();
            $table->unsignedInteger('superseded_probation_remaining_days')->nullable();

            $table->string('action');
            $table->string('status')->default('active');

            $table->text('reason');
            $table->text('details')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('eligible_for_review_at')->nullable();
            $table->text('restoration_requirements')->nullable();
            $table->text('member_response')->nullable();
            $table->timestamp('member_responded_at')->nullable();
            $table->timestamp('review_requested_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reinstatement_eligible_at')->nullable();
            $table->boolean('permanently_ineligible')->default(false);

            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'action', 'status']);
            $table->index(['user_id', 'eligible_for_review_at']);
            $table->index(
                ['user_id', 'action', 'status', 'review_requested_at'],
                'membership_enforcements_review_request_idx'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_enforcements');
    }
};
