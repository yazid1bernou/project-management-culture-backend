<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->date('project_launch_date')->nullable()->after('supporting_institution');
            $table->date('project_receipt_date')->nullable()->after('project_launch_date');
            $table->text('project_output')->nullable()->after('project_receipt_date');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn([
                'project_launch_date',
                'project_receipt_date',
                'project_output',
            ]);
        });
    }
};
