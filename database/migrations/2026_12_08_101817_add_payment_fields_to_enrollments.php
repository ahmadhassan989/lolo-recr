<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->decimal('amount_paid', 10, 2)->nullable()->after('cohort_id');
            $table->string('payment_method', 30)->nullable()->after('amount_paid');
            $table->timestamp('paid_at')->nullable()->after('payment_method');
            $table->string('payment_note')->nullable()->after('paid_at');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn(['amount_paid', 'payment_method', 'paid_at', 'payment_note']);
        });
    }
};
