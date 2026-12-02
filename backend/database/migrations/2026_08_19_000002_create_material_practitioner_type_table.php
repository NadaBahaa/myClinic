<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_practitioner_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained('materials_tools')->cascadeOnDelete();
            $table->foreignId('practitioner_type_id')->constrained('practitioner_types')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['material_id', 'practitioner_type_id'], 'material_pt_unique');
        });

        $now = now();
        $materialIds = DB::table('materials_tools')->pluck('id');
        $ptIds = DB::table('practitioner_types')->pluck('id');
        $serviceIds = DB::table('services')->pluck('id');

        foreach ($materialIds as $materialId) {
            foreach ($ptIds as $ptId) {
                DB::table('material_practitioner_type')->insert([
                    'material_id'          => $materialId,
                    'practitioner_type_id' => $ptId,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }

            $linked = DB::table('service_material')->where('material_id', $materialId)->exists();
            $firstServiceId = $serviceIds->first();
            if (! $linked && $firstServiceId) {
                DB::table('service_material')->insert([
                    'service_id'       => $firstServiceId,
                    'material_id'      => $materialId,
                    'default_quantity' => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('material_practitioner_type');
    }
};
