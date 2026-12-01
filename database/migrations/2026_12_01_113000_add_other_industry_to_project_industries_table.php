<?php

use App\Models\ProjectIndustries;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $exists = ProjectIndustries::query()
            ->where('name->vi', 'Khác')
            ->orWhere('name->en', 'Other')
            ->orWhere('name', 'Khác')
            ->exists();

        if (!$exists) {
            ProjectIndustries::create([
                'name' => [
                    'vi' => 'Khác',
                    'en' => 'Other',
                ],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        ProjectIndustries::query()
            ->where('name->vi', 'Khác')
            ->where('name->en', 'Other')
            ->delete();
    }
};
