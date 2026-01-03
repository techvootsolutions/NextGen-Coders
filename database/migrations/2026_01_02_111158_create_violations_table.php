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
        Schema::create('violations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('file_id');
            $table->unsignedBigInteger('project_id');
            $table->unsignedBigInteger('rule_id')->nullable();
            $table->string('rule_name')->nullable(); // Name of the violated rule
            $table->text('description'); // Description of the violation
            $table->enum('severity', ['Low', 'Medium', 'High']);
            $table->integer('line_number')->nullable(); // Line where violation occurs
            $table->text('code_snippet')->nullable(); // Code that violates the rule
            $table->text('suggestion'); // Suggested fix
            $table->string('category')->default('general'); // e.g., 'security', 'performance', 'style'
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('violations');
    }
};
