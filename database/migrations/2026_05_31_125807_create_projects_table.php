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
        Schema::create('projects', function (Blueprint $table) {
                $table->id();
                $table->integer('project_number')->unique();
                $table->string('coordinator_name');
                $table->string('project_name');
                $table->text('supporting_institution');
                $table->string('project_file')->nullable(); // رابط الملف
                $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
                $table->enum('status', ['pending', 'approved', 'changes_requested' , 'rejected'])->default('pending');
                $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
