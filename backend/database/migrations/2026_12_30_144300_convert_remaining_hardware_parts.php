<?php

use App\Services\HardwarePartConverter;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        (new HardwarePartConverter)->convert();
    }

    public function down(): void
    {
        // Hardware parts stay as assets after conversion.
    }
};
