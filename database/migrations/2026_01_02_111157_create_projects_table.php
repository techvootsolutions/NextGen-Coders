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
            $table->unsignedBigInteger('user_id');
            $table->string('name');
            $table->string('language'); // Python, JavaScript, Java, PHP, C++, etc.
            $table->string('zip_filename')->nullable();
            $table->string('extracted_path')->nullable(); // Path where zip was extracted
            $table->integer('total_files')->default(0);
            $table->integer('scanned_files')->default(0);
            $table->decimal('quality_score', 5, 2)->nullable(); // 0-100
            $table->enum('status', ['pending', 'extracting', 'scanning', 'completed', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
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
