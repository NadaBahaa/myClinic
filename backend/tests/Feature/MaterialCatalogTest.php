<?php

namespace Tests\Feature;

use App\Models\MaterialOrTool;
use App\Models\PractitionerType;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesMedicalFixtures;
use Tests\TestCase;

class MaterialCatalogTest extends TestCase
{
    use CreatesMedicalFixtures, RefreshDatabase;

    /**
     * @return array{
     *   derm: PractitionerType,
     *   laser: PractitionerType,
     *   filler: Service,
     *   laserSvc: Service,
     *   ha: MaterialOrTool,
     *   handpiece: MaterialOrTool
     * }
     */
    private function seedCatalog(): array
    {
        $derm = PractitionerType::create(['name' => 'Dermatologist', 'category' => 'Medical']);
        $laser = PractitionerType::create(['name' => 'Laser Specialist', 'category' => 'Aesthetic']);

        $filler = Service::factory()->create(['name' => 'Dermal Fillers']);
        $laserSvc = Service::factory()->create(['name' => 'Laser Hair Removal']);
        $filler->practitionerTypes()->attach($derm->id);
        $laserSvc->practitionerTypes()->attach($laser->id);

        $ha = MaterialOrTool::create([
            'name'           => 'HA Filler',
            'type'           => 'material',
            'unit_price'     => 50,
            'unit'           => 'ml',
            'stock_quantity' => 10,
        ]);
        $ha->practitionerTypes()->attach($derm->id);
        $ha->services()->attach($filler->id, ['default_quantity' => 1]);

        $handpiece = MaterialOrTool::create([
            'name'           => 'Laser Handpiece',
            'type'           => 'tool',
            'unit_price'     => 500,
            'unit'           => 'piece',
            'stock_quantity' => null,
        ]);
        $handpiece->practitionerTypes()->attach($laser->id);
        $handpiece->services()->attach($laserSvc->id, ['default_quantity' => 1]);

        return compact('derm', 'laser', 'filler', 'laserSvc', 'ha', 'handpiece');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function materialList(): array
    {
        $payload = $this->getJson('/api/v1/materials-tools')->assertOk()->json();
        $list = $payload['data'] ?? $payload;

        return array_values(is_array($list) ? $list : []);
    }

    public function test_admin_sees_all_materials(): void
    {
        $this->seedCatalog();
        $this->actingAsRole('admin');

        $ids = collect($this->materialList())->pluck('name')->all();

        $this->assertContains('HA Filler', $ids);
        $this->assertContains('Laser Handpiece', $ids);
    }

    public function test_doctor_sees_only_own_profession_inventory(): void
    {
        $catalog = $this->seedCatalog();
        ['user' => $user, 'doctor' => $doctor] = $this->createDoctorUser();
        $doctor->update(['practitioner_type_id' => $catalog['derm']->id]);

        Sanctum::actingAs($user);

        $names = collect($this->materialList())->pluck('name')->all();

        $this->assertSame(['HA Filler'], $names);
        $this->getJson('/api/v1/materials-tools/'.$catalog['handpiece']->uuid)->assertForbidden();
        $this->getJson('/api/v1/materials-tools/'.$catalog['ha']->uuid)->assertOk();
    }

    public function test_create_requires_practitioner_types_and_services(): void
    {
        $this->actingAsRole('admin');

        $this->postJson('/api/v1/materials-tools', [
            'name'          => 'A',
            'type'          => 'material',
            'unitPrice'     => -1,
            'unit'          => '',
            'stockQuantity' => -2,
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'unitPrice', 'unit', 'stockQuantity', 'practitionerTypeIds', 'serviceIds']);
    }

    public function test_admin_can_create_linked_material(): void
    {
        $catalog = $this->seedCatalog();
        $this->actingAsRole('admin');

        $this->postJson('/api/v1/materials-tools', [
            'name'                => 'Nitrile Gloves',
            'type'                => 'material',
            'unitPrice'           => 12.5,
            'unit'                => 'box',
            'stockQuantity'       => 40,
            'practitionerTypeIds' => [$catalog['derm']->uuid],
            'serviceIds'          => [$catalog['filler']->uuid],
        ])->assertCreated()
            ->assertJsonPath('name', 'Nitrile Gloves');

        $this->assertDatabaseHas('materials_tools', ['name' => 'Nitrile Gloves']);
    }

    public function test_cannot_link_service_from_another_profession(): void
    {
        $catalog = $this->seedCatalog();
        $this->actingAsRole('admin');

        $this->postJson('/api/v1/materials-tools', [
            'name'                => 'Wrong Link',
            'type'                => 'material',
            'unitPrice'           => 10,
            'unit'                => 'ml',
            'stockQuantity'       => 1,
            'practitionerTypeIds' => [$catalog['derm']->uuid],
            'serviceIds'          => [$catalog['laserSvc']->uuid],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['serviceIds']);
    }

    public function test_doctor_cannot_assign_another_profession(): void
    {
        $catalog = $this->seedCatalog();
        ['user' => $user, 'doctor' => $doctor] = $this->createDoctorUser();
        $doctor->update(['practitioner_type_id' => $catalog['derm']->id]);
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/materials-tools', [
            'name'                => 'Off-profession item',
            'type'                => 'material',
            'unitPrice'           => 10,
            'unit'                => 'ml',
            'stockQuantity'       => 1,
            'practitionerTypeIds' => [$catalog['laser']->uuid],
            'serviceIds'          => [$catalog['laserSvc']->uuid],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['practitionerTypeIds']);
    }

    public function test_session_cannot_use_another_profession_material(): void
    {
        $catalog = $this->seedCatalog();
        ['user' => $user, 'doctor' => $doctor] = $this->createDoctorUser();
        $doctor->update(['practitioner_type_id' => $catalog['derm']->id]);
        ['file' => $file] = $this->createPatientWithFileForDoctor($doctor);
        Sanctum::actingAs($user);

        $this->postJson("/api/v1/patient-files/{$file->uuid}/sessions", [
            'date'          => now()->toDateString(),
            'serviceName'   => 'Dermal Fillers',
            'servicePrice'  => 100,
            'performedBy'   => $doctor->name,
            'materialsUsed' => [[
                'materialId' => $catalog['handpiece']->uuid,
                'quantity'   => 1,
                'unitPrice'  => 500,
            ]],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['materialsUsed.0.materialId']);
    }
}
