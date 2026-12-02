<?php

namespace Tests\Feature;

use App\Jobs\SendEndOfDayReportJob;
use App\Models\Appointment;
use App\Models\MaterialOrTool;
use App\Models\Service;
use App\Models\Setting;
use App\Models\StaffNotification;
use App\Services\LowStockAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Concerns\CreatesMedicalFixtures;
use Tests\TestCase;

class ClinicOperationsTest extends TestCase
{
    use CreatesMedicalFixtures, RefreshDatabase;

    public function test_accountant_cannot_checkout(): void
    {
        $this->actingAsRole('accountant');
        ['doctor' => $doctor] = $this->createDoctorUser();
        $patient = \App\Models\Patient::factory()->create();
        $service = $this->createService();
        $appointment = Appointment::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id'  => $doctor->id,
            'date'       => now()->toDateString(),
            'start_time' => now()->subHour()->format('H:i'),
            'end_time'   => now()->addHour()->format('H:i'),
            'status'     => 'scheduled',
        ]);
        $appointment->services()->attach($service->id, ['service_name' => $service->name]);

        $this->postJson("/api/v1/appointments/{$appointment->uuid}/checkout", [
            'paymentAmount' => 50,
            'paymentMethod' => 'cash',
        ])->assertForbidden();
    }

    public function test_checkout_notifies_doctor_and_clinical_confirm_clears_queue(): void
    {
        $assistant = $this->actingAsRole('assistant');
        ['user' => $doctorUser, 'doctor' => $doctor] = $this->createDoctorUser();
        $patient = \App\Models\Patient::factory()->create();
        $service = Service::factory()->create(['price' => 200]);
        $appointment = Appointment::factory()->create([
            'patient_id' => $patient->id,
            'doctor_id'  => $doctor->id,
            'date'       => now()->toDateString(),
            'start_time' => now()->subHour()->format('H:i'),
            'end_time'   => now()->addHour()->format('H:i'),
            'status'     => 'scheduled',
        ]);
        $appointment->services()->attach($service->id, ['service_name' => $service->name]);

        $this->postJson("/api/v1/appointments/{$appointment->uuid}/checkout", [
            'paymentAmount' => 180,
            'paymentMethod' => 'visa',
        ])->assertOk()
            ->assertJsonPath('sessionRecord.paymentMethod', 'visa')
            ->assertJsonPath('sessionRecord.paymentAmount', 180);

        $this->assertDatabaseHas('staff_notifications', [
            'user_id' => $doctorUser->id,
            'type'    => 'session_awaiting_clinical',
        ]);

        Sanctum::actingAs($doctorUser);
        $pending = $this->getJson('/api/v1/sessions/pending-clinical')->assertOk()->json();
        $this->assertCount(1, $pending['data'] ?? $pending);

        $session = $pending['data'][0] ?? $pending[0];
        $fileId = $session['patientFileId'];
        $this->postJson("/api/v1/patient-files/{$fileId}/sessions/{$session['id']}/clinical-confirm", [
            'clinicalNotes' => 'Used filler, photos uploaded later',
        ])->assertOk()->assertJsonPath('clinicalNotes', 'Used filler, photos uploaded later');

        $this->getJson('/api/v1/sessions/pending-clinical')->assertOk()->assertExactJson([]);
    }

    public function test_user_can_update_locale(): void
    {
        $user = $this->actingAsRole('assistant');
        $this->putJson('/api/v1/auth/locale', ['locale' => 'ar'])
            ->assertOk()
            ->assertJsonPath('locale', 'ar');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => 'ar']);
    }

    public function test_only_admin_can_change_currency(): void
    {
        $this->actingAsRole('assistant');
        $this->putJson('/api/v1/settings', ['currency' => 'USD'])->assertForbidden();

        $this->actingAsRole('admin');
        $this->putJson('/api/v1/settings', ['currency' => 'USD'])
            ->assertOk()
            ->assertJsonPath('currency', 'USD');
    }

    public function test_spreadsheet_template_and_patient_import(): void
    {
        $this->actingAsRole('admin');
        $this->get('/api/v1/data-exchange/patients/template')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray(
            ['name', 'email', 'phone', 'date_of_birth', 'address', 'emergency_contact', 'notes'],
            null,
            'A1'
        );
        $spreadsheet->getActiveSheet()->fromArray(
            ['Imported Patient', 'import@example.com', '01099999999', '1991-02-02', 'Cairo', '', ''],
            null,
            'A2'
        );
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        (new Xlsx($spreadsheet))->save($tmp);

        $this->post('/api/v1/data-exchange/patients/import', [
            'file' => new UploadedFile($tmp, 'patients.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('created', 1);

        $this->assertDatabaseHas('patients', ['email' => 'import@example.com']);
        @unlink($tmp);
    }

    public function test_end_of_day_report_is_mailed(): void
    {
        Mail::fake();
        Setting::set('eod_report_emails', 'owner@clinic.com');
        Setting::set('currency', 'EGP');

        SendEndOfDayReportJob::dispatchSync(now()->toDateString());

        Mail::assertSent(\App\Mail\EndOfDayReportMail::class, function (\App\Mail\EndOfDayReportMail $mail) {
            return $mail->hasTo('owner@clinic.com')
                && str_contains($mail->bodyText, 'PATIENTS & PAYMENTS')
                && str_contains($mail->bodyText, 'MATERIALS USED TODAY')
                && str_contains($mail->bodyText, 'STOCK LEFT');
        });
    }

    public function test_end_of_day_report_api_returns_patients_payments_and_stock(): void
    {
        $this->actingAsRole('admin');
        Setting::set('currency', 'EGP');

        $response = $this->getJson('/api/v1/reports/end-of-day?date='.now()->toDateString())
            ->assertOk()
            ->assertJsonStructure([
                'date',
                'clinic',
                'currency',
                'summary' => [
                    'unique_patients',
                    'payments_total',
                    'materials_qty_used',
                    'low_stock_items',
                ],
                'patients',
                'materialsUsed',
                'stockSnapshot',
            ]);

        $this->assertSame('EGP', $response->json('currency'));
    }

    public function test_low_stock_alerts_admins_and_doctors(): void
    {
        Setting::set('low_stock_threshold', '5');
        $admin = $this->actingAsRole('admin');
        ['user' => $doctorUser] = $this->createDoctorUser();

        $material = MaterialOrTool::create([
            'name'           => 'Serum X',
            'type'           => 'material',
            'unit_price'     => 10,
            'unit'           => 'ml',
            'stock_quantity' => 4,
        ]);

        app(LowStockAlertService::class)->checkAndNotify($material);

        $this->assertDatabaseHas('staff_notifications', [
            'user_id' => $admin->id,
            'type'    => 'low_stock',
        ]);
        $this->assertDatabaseHas('staff_notifications', [
            'user_id' => $doctorUser->id,
            'type'    => 'low_stock',
        ]);

        Sanctum::actingAs($admin);
        $this->getJson('/api/v1/staff-notifications')
            ->assertOk()
            ->assertJsonFragment(['type' => 'low_stock']);
    }
}
