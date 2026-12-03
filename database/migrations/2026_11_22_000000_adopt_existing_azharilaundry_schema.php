<?php

use App\Support\Database\AzharilaundryBaselineSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        AzharilaundryBaselineSchema::createMissingTables(DB::connection($this->getConnection()));
    }

    public function down(): void
    {
        // The baseline records an existing schema and never removes application tables.
    }
};
