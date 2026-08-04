<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('help_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('helper_id')->constrained('users')->restrictOnDelete();
            $table->text('comment');
            $table->string('status')->default('pending')->index();
            $table->timestamps();

            $table->unique(['help_request_id', 'helper_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
