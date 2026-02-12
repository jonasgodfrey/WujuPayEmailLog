<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incoming_emails', function (Blueprint $table) {
            $table->id();
            $table->string('message_id')->nullable()->unique();
            $table->string('from_email')->nullable();
            $table->string('from_name')->nullable();
            $table->string('to_email')->nullable();
            $table->string('reply_to_email')->nullable();
            $table->string('subject')->nullable();
            $table->longText('body')->nullable();
            $table->json('attachments')->nullable();
            $table->string('reference_number')->nullable()->index();
            $table->string('transfer_date')->nullable();
            $table->string('amount')->nullable();
            $table->text('transfer_message')->nullable();
            $table->string('sender_name')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incoming_emails');
    }
};
