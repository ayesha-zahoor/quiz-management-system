
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_quiz_generations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();

            $table->string('quiz_title');
            $table->string('source_type', 30);
            $table->string('source_file_name')->nullable();
            $table->string('source_file_path')->nullable();
            $table->longText('source_text')->nullable();

            $table->string('difficulty', 30)->default('easy');
            $table->string('language', 50)->default('English');
            $table->unsignedInteger('question_count');
            $table->unsignedInteger('total_marks')->default(0);
            $table->unsignedInteger('pass_marks')->default(0);
            $table->unsignedInteger('time_limit_minutes')->nullable();

            $table->string('status', 30)->default('processing');
            $table->text('error_message')->nullable();

            $table->foreignId('generated_quiz_id')
                ->nullable()
                ->constrained('quizzes')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_quiz_generations');
    }
};
