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
        Schema::create('bulk_user_imports', function (Blueprint $table) {
             $table->id();

            $table->foreignId('institute_id')
                ->constrained('institutes')
                ->cascadeOnDelete();

            $table->foreignId('imported_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('user_type', 20);
            $table->string('file_name');
            $table->string('file_path')->nullable();

            $table->unsignedInteger('total_records')->default(0);
            $table->unsignedInteger('successful_records')->default(0);
            $table->unsignedInteger('failed_records')->default(0);

            $table->string('status', 30)->default('pending');

            $table->string('credentials_file_path')->nullable();
            $table->timestamp('credentials_expires_at')->nullable();
            $table->timestamp('credentials_downloaded_at')->nullable();

            $table->timestamps();
   
    });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bulk_user_imports');
    }
};
