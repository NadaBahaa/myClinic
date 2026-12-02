<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('locale', 8)->default('en')->after('is_active');
        });

        Schema::table('session_records', function (Blueprint $table) {
            $table->string('payment_method', 16)->nullable()->after('notes');
            $table->decimal('payment_amount', 10, 2)->nullable()->after('payment_method');
            $table->timestamp('payment_confirmed_at')->nullable()->after('payment_amount');
            $table->unsignedBigInteger('payment_confirmed_by')->nullable()->after('payment_confirmed_at');
            $table->timestamp('clinical_confirmed_at')->nullable()->after('payment_confirmed_by');
            $table->unsignedBigInteger('clinical_confirmed_by')->nullable()->after('clinical_confirmed_at');
            $table->text('clinical_notes')->nullable()->after('clinical_confirmed_by');
        });

        Schema::create('staff_notifications', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('type', 64);
            $table->string('title', 191);
            $table->text('body')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });

        DB::table('settings')->updateOrInsert(
            ['key' => 'currency'],
            ['value' => 'EGP', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'eod_report_emails'],
            ['value' => '', 'created_at' => now(), 'updated_at' => now()]
        );
        DB::table('settings')->updateOrInsert(
            ['key' => 'clinic_name'],
            ['value' => 'Derma Cure Clinic', 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_notifications');

        Schema::table('session_records', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method',
                'payment_amount',
                'payment_confirmed_at',
                'payment_confirmed_by',
                'clinical_confirmed_at',
                'clinical_confirmed_by',
                'clinical_notes',
            ]);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
