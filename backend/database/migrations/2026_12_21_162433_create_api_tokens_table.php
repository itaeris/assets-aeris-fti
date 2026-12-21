<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('api_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->timestamps();
        });

        $now = now();

        DB::table('users')
            ->whereNotNull('api_token')
            ->orderBy('id')
            ->each(function (object $user) use ($now): void {
                DB::table('api_tokens')->insert([
                    'user_id' => $user->id,
                    'token' => $user->api_token,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
