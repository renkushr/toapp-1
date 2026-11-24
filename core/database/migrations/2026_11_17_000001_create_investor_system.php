<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('investors', function (Blueprint $table) {
            $table->id();
            $table->string('firstname', 80)->nullable();
            $table->string('lastname', 80)->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('status')->default(true);
            $table->unsignedBigInteger('invitation_id')->nullable()->index();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('investor_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email')->index();
            $table->string('code', 32)->unique();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('resend_requested_at')->nullable();
            $table->unsignedBigInteger('investor_id')->nullable()->index();
            $table->unsignedBigInteger('created_by_admin_id')->nullable()->index();
            $table->unsignedBigInteger('resent_by_admin_id')->nullable()->index();
            $table->unsignedSmallInteger('send_count')->default(0);
            $table->timestamps();
        });

        Schema::create('investor_packages', function (Blueprint $table) {
            $table->id();
            $table->string('name', 160);
            $table->text('description')->nullable();
            $table->unsignedInteger('min_amount')->default(100); // USD whole dollars
            $table->unsignedInteger('max_amount')->nullable();
            $table->boolean('status')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('investor_investments', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('investor_id')->constrained('investors')->cascadeOnDelete();
            $table->foreignId('investor_package_id')->constrained('investor_packages')->restrictOnDelete();
            $table->unsignedInteger('amount'); // USD whole dollars, multiple of 100
            $table->string('status', 32)->default('requested')->index();
            $table->string('payment_provider', 16)->nullable(); // stripe|paypal
            $table->string('payment_session_id')->nullable()->index();
            $table->string('payment_intent_id')->nullable()->index();
            $table->string('payment_url', 500)->nullable();
            $table->timestamp('checkout_expires_at')->nullable()->index();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->string('failure_reason', 255)->nullable();
            $table->json('payment_meta')->nullable();
            $table->timestamps();
        });

        Schema::create('investor_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('action', 80)->index();
            $table->string('actor_type', 32)->nullable(); // admin|investor|system
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('subject_type', 80)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('investor_audit_logs');
        Schema::dropIfExists('investor_investments');
        Schema::dropIfExists('investor_packages');
        Schema::dropIfExists('investor_invitations');
        Schema::dropIfExists('investors');
    }
};
