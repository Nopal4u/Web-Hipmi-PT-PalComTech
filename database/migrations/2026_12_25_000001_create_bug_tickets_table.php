<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bug_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code', 20)->unique();
            $table->string('reporter_name', 80);
            $table->string('reporter_contact', 80)->nullable();
            $table->string('title', 160);
            $table->string('page_url', 120)->nullable();
            $table->string('priority', 20)->default('sedang');
            $table->text('description');
            $table->string('screenshot', 255)->nullable();
            $table->string('status', 20)->default('baru');
            $table->text('admin_note')->nullable();
            $table->timestamps();

            $table->index(['status', 'priority']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_tickets');
    }
};
