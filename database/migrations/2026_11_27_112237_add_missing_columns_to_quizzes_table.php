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
        Schema::table('quizzes', function (Blueprint $table) {
             if (!Schema::hasColumn('quizzes', 'institute_id')) {
                $table->unsignedBigInteger('institute_id')->nullable()->after('id');
            }
            if (!Schema::hasColumn('quizzes', 'subject_id')) {
                $table->unsignedBigInteger('subject_id')->nullable()->after('class_id');
            }
            if (!Schema::hasColumn('quizzes', 'total_marks')) {
                $table->integer('total_marks')->default(0);
            }
            if (!Schema::hasColumn('quizzes', 'pass_marks')) {
                $table->unsignedInteger('pass_marks')->default(0);
            }
        });

        DB::statement('
            UPDATE quizzes q
            JOIN classes c ON c.id = q.class_id
            SET q.institute_id = c.institute_id
            WHERE q.institute_id IS NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
             $table->dropColumn(['institute_id']);
        });
    }
};
