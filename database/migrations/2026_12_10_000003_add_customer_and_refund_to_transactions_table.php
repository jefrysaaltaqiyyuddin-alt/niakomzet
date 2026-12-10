<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('customer_id')->nullable()->after('user_id')->constrained('customers')->nullOnDelete();
            $table->string('status', 25)->default('completed')->after('notes');
            $table->text('refund_reason')->nullable()->after('status');
            $table->foreignId('refund_requested_by')->nullable()->after('refund_reason')->constrained('users')->nullOnDelete();
            $table->timestamp('refund_requested_at')->nullable()->after('refund_requested_by');
            $table->foreignId('refund_reviewed_by')->nullable()->after('refund_requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('refund_reviewed_at')->nullable()->after('refund_reviewed_by');
            $table->text('refund_review_notes')->nullable()->after('refund_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['refund_requested_by']);
            $table->dropForeign(['refund_reviewed_by']);
            $table->dropColumn([
                'customer_id',
                'status',
                'refund_reason',
                'refund_requested_by',
                'refund_requested_at',
                'refund_reviewed_by',
                'refund_reviewed_at',
                'refund_review_notes',
            ]);
        });
    }
};
