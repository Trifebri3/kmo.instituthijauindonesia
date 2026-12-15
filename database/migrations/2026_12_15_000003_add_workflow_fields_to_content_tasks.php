<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('content_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('content_tasks', 'step_order')) {
                $table->unsignedInteger('step_order')->default(1)->after('is_primary_pic');
            }
            if (!Schema::hasColumn('content_tasks', 'flow_mode')) {
                $table->string('flow_mode', 20)->default('parallel')->after('step_order');
            }
            if (!Schema::hasColumn('content_tasks', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('content_tasks', function (Blueprint $table) {
            $table->dropColumn(['step_order', 'flow_mode', 'completed_at']);
        });
    }
};
