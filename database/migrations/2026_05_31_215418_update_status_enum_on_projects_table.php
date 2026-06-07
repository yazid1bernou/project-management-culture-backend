<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        // Pour PostgreSQL, il faut recréer la colonne avec le nouvel enum
        DB::statement("ALTER TABLE projects DROP CONSTRAINT projects_status_check;");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status::text = ANY (ARRAY['pending'::text, 'approved'::text, 'changes_requested'::text, 'rejected'::text]));");
    }

    public function down()
    {
        DB::statement("ALTER TABLE projects DROP CONSTRAINT projects_status_check;");
        DB::statement("ALTER TABLE projects ADD CONSTRAINT projects_status_check CHECK (status::text = ANY (ARRAY['pending'::text, 'approved'::text, 'changes_requested'::text]));");
    }
};