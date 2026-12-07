
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_practice_quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->string('title');
            $table->string('source_type', 30);
            $table->string('source_file_name')->nullable();
            $table->string('source_file_path')->nullable();
            $table->longText('source_text')->nullable();
            $table->string('difficulty', 30)->default('easy');
            $table->string('language', 50)->default('English');
            $table->unsignedInteger('question_count');
            $table->unsignedInteger('total_marks')->default(0);
            $table->string('status', 30)->default('processing');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'created_at'], 'practice_student_created_idx');
        });

        Schema::create('student_practice_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_quiz_id')
                ->constrained('student_practice_quizzes')
                ->cascadeOnDelete();
            $table->longText('question_text');
            $table->longText('explanation')->nullable();
            $table->unsignedInteger('marks')->default(1);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('student_practice_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_question_id')
                ->constrained('student_practice_questions')
                ->cascadeOnDelete();
            $table->text('option_text');
            $table->boolean('is_correct')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('student_practice_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_quiz_id')
                ->constrained('student_practice_quizzes')
                ->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('total_marks')->default(0);
            $table->string('status', 30)->default('in_progress');
            $table->timestamp('started_at');
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(
                ['practice_quiz_id', 'student_id', 'status'],
                'practice_attempt_quiz_student_status_idx'
            );
        });

        Schema::create('student_practice_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('practice_attempt_id')
                ->constrained('student_practice_attempts')
                ->cascadeOnDelete();
            $table->foreignId('practice_question_id')
                ->constrained('student_practice_questions')
                ->cascadeOnDelete();
            $table->foreignId('selected_option_id')
                ->nullable()
                ->constrained('student_practice_options')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['practice_attempt_id', 'practice_question_id'],
                'practice_answer_attempt_question_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_practice_answers');
        Schema::dropIfExists('student_practice_attempts');
        Schema::dropIfExists('student_practice_options');
        Schema::dropIfExists('student_practice_questions');
        Schema::dropIfExists('student_practice_quizzes');
    }
};
