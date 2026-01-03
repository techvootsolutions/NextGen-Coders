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
        Schema::create('rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable(); // null = system rule
            $table->string('name');
            $table->text('description');
            $table->string('language'); // Programming language this rule applies to (or 'all')
            $table->enum('severity', ['Low', 'Medium', 'High'])->default('Medium');
            $table->string('category')->default('general');
            $table->text('pattern')->nullable(); // Regex or pattern to match
            $table->text('ai_prompt')->nullable(); // Custom AI prompt for this rule
            $table->boolean('is_active')->default(true);
            $table->boolean('is_custom')->default(false); // Custom user rule vs system rule
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rules');
    }
};
