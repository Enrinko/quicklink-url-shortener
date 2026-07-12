<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Unique index doubles as the point-lookup index for redirects.
            $table->string('code', 32)->unique();
            $table->text('original_url');
            $table->timestamp('expires_at')->nullable();
            $table->unsignedBigInteger('clicks_count')->default(0);
            $table->timestamp('last_visited_at')->nullable();
            $table->timestamps();

            // Matches the dashboard query: user's links, newest first, paginated.
            $table->index(['user_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('links');
    }
};
