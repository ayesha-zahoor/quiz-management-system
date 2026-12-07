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
        Schema::table('classes', function (Blueprint $table) {
               if (!Schema::hasColumn('classes', 'institute_id')) {
                $table->foreignId('institute_id')->nullable()->after('id')
                      ->constrained('institutes')->cascadeOnDelete();
            }
            if (!Schema::hasColumn('classes', 'class_name')) {
                $table->string('class_name', 100)->after('institute_id');
            }
            if (!Schema::hasColumn('classes', 'group')) {
                $table->string('group', 50)->default('primary')->after('class_name');
            }
            if (!Schema::hasColumn('classes', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('group');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
                $table->dropColumn(['group', 'sort_order']);
        });
    }
};
