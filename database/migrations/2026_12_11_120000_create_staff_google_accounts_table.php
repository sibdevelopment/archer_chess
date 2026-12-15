<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_google_accounts', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained('users')->cascadeOnDelete();
            $table->string('email', 254)->unique();
            $table->string('google_subject', 255)->nullable()->unique();
            $table->uuid('session_key');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_google_accounts');
    }
};
