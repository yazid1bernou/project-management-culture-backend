<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->timestamp('resubmitted_at')->nullable()->after('status');
            $table->text('clerk_response')->nullable()->after('resubmitted_at');
        });

        DB::statement('ALTER TABLE projects DROP CONSTRAINT IF EXISTS projects_status_check;');
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status::text = ANY (ARRAY['pending'::text, 'approved'::text, 'changes_requested'::text, 'rejected'::text, 'resubmitted'::text]));");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE projects DROP CONSTRAINT IF EXISTS projects_status_check;');
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status::text = ANY (ARRAY['pending'::text, 'approved'::text, 'changes_requested'::text, 'rejected'::text]));");

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['resubmitted_at', 'clerk_response']);
        });
    }
};
