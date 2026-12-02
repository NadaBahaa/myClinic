<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\MaterialOrTool;
use App\Models\Patient;
use App\Models\PatientFile;
use App\Models\PractitionerType;
use App\Models\Service;
use App\Models\SessionRecord;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DataExchangeService
{
    public const ENTITIES = ['patients', 'doctors', 'services', 'materials', 'sales'];

    /** @return list<string> */
    public function headers(string $entity): array
    {
        return match ($entity) {
            'patients'  => ['name', 'email', 'phone', 'date_of_birth', 'address', 'emergency_contact', 'notes'],
            'doctors'   => ['name', 'email', 'phone', 'specialty', 'experience', 'qualifications', 'license_number'],
            'services'  => ['name', 'category', 'duration', 'price', 'description', 'popular'],
            'materials' => ['name', 'type', 'unit_price', 'unit', 'stock_quantity', 'supplier', 'notes', 'practitioner_types', 'services'],
            'sales'     => ['date', 'patient_email', 'doctor_email', 'service_name', 'service_price', 'payment_amount', 'payment_method', 'performed_by', 'notes'],
            default     => [],
        };
    }

    public function template(string $entity): StreamedResponse
    {
        $this->assertEntity($entity);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = $this->headers($entity);
        $sheet->fromArray($headers, null, 'A1');
        $sheet->fromArray($this->exampleRow($entity), null, 'A2');

        return $this->download($spreadsheet, "{$entity}-template.xlsx");
    }

    public function export(string $entity): StreamedResponse
    {
        $this->assertEntity($entity);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $headers = $this->headers($entity);
        $sheet->fromArray($headers, null, 'A1');

        $row = 2;
        foreach ($this->exportRows($entity) as $values) {
            $sheet->fromArray($values, null, "A{$row}");
            $row++;
        }

        return $this->download($spreadsheet, "{$entity}-".now()->format('Y-m-d').'.xlsx');
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: string[]}
     */
    public function import(string $entity, UploadedFile $file): array
    {
        $this->assertEntity($entity);
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);
        if (empty($rows)) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['Spreadsheet is empty.']];
        }

        $headerRow = array_shift($rows);
        $columns = $this->mapColumns($headerRow, $this->headers($entity));

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $mapped = [];
            foreach ($this->headers($entity) as $header) {
                $mapped[$header] = trim((string) ($row[$columns[$header]] ?? ''));
            }

            if ($this->isEmptyRow($mapped)) {
                $skipped++;
                continue;
            }

            try {
                $result = $this->upsert($entity, $mapped);
                if ($result === 'created') {
                    $created++;
                } elseif ($result === 'updated') {
                    $updated++;
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $errors[] = "Row {$line}: ".$e->getMessage();
                $skipped++;
            }
        }

        return compact('created', 'updated', 'skipped', 'errors');
    }

    private function upsert(string $entity, array $row): string
    {
        return match ($entity) {
            'patients'  => $this->upsertPatient($row),
            'doctors'   => $this->upsertDoctor($row),
            'services'  => $this->upsertService($row),
            'materials' => $this->upsertMaterial($row),
            'sales'     => $this->upsertSale($row),
            default     => 'skipped',
        };
    }

    private function upsertPatient(array $row): string
    {
        if ($row['name'] === '' || $row['phone'] === '') {
            throw new \InvalidArgumentException('name and phone are required.');
        }
        $data = [
            'name'              => $row['name'],
            'email'             => $row['email'] ?: null,
            'phone'             => $row['phone'],
            'date_of_birth'     => $row['date_of_birth'] ?: null,
            'address'           => $row['address'] ?: null,
            'emergency_contact' => $row['emergency_contact'] ?: null,
            'notes'             => $row['notes'] ?: null,
        ];
        $existing = $row['email']
            ? Patient::where('email', $row['email'])->first()
            : Patient::where('phone', $row['phone'])->where('name', $row['name'])->first();
        if ($existing) {
            $existing->update($data);

            return 'updated';
        }
        Patient::create($data);

        return 'created';
    }

    private function upsertDoctor(array $row): string
    {
        if ($row['name'] === '' || $row['email'] === '') {
            throw new \InvalidArgumentException('name and email are required.');
        }
        $data = [
            'name'            => $row['name'],
            'email'           => $row['email'],
            'phone'           => $row['phone'] ?: null,
            'specialty'       => $row['specialty'] ?: 'General',
            'experience'      => (int) ($row['experience'] ?: 0),
            'qualifications'  => $row['qualifications'] ?: null,
            'license_number'  => $row['license_number'] ?: null,
        ];
        $existing = Doctor::where('email', $row['email'])->first();
        if ($existing) {
            $existing->update($data);

            return 'updated';
        }
        Doctor::create($data);

        return 'created';
    }

    private function upsertService(array $row): string
    {
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('name is required.');
        }
        $data = [
            'name'        => $row['name'],
            'category'    => $row['category'] ?: 'General',
            'duration'    => (int) ($row['duration'] ?: 30),
            'price'       => (float) ($row['price'] ?: 0),
            'description' => $row['description'] ?: null,
            'popular'     => in_array(strtolower($row['popular']), ['1', 'true', 'yes'], true),
        ];
        $existing = Service::where('name', $row['name'])->first();
        if ($existing) {
            $existing->update($data);

            return 'updated';
        }
        Service::create($data);

        return 'created';
    }

    private function upsertMaterial(array $row): string
    {
        if ($row['name'] === '') {
            throw new \InvalidArgumentException('name is required.');
        }
        $type = strtolower($row['type'] ?: 'material');
        if (! in_array($type, ['material', 'tool'], true)) {
            throw new \InvalidArgumentException('type must be material or tool.');
        }
        $data = [
            'name'           => $row['name'],
            'type'           => $type,
            'unit_price'     => (float) ($row['unit_price'] ?: 0),
            'unit'           => $row['unit'] ?: 'ml',
            'stock_quantity' => $type === 'material' ? (int) ($row['stock_quantity'] ?: 0) : 0,
            'supplier'       => $row['supplier'] ?: null,
            'notes'          => $row['notes'] ?: null,
        ];
        $existing = MaterialOrTool::where('name', $row['name'])->where('type', $type)->first();
        if ($existing) {
            $existing->update($data);
            $this->syncMaterialLinks($existing, $row);

            return 'updated';
        }
        $item = MaterialOrTool::create($data);
        $this->syncMaterialLinks($item, $row);

        return 'created';
    }

    private function syncMaterialLinks(MaterialOrTool $item, array $row): void
    {
        $ptNames = collect(preg_split('/[,;]+/', (string) ($row['practitioner_types'] ?? '')) ?: [])
            ->map(fn ($n) => trim($n))->filter()->unique()->all();
        $serviceNames = collect(preg_split('/[,;]+/', (string) ($row['services'] ?? '')) ?: [])
            ->map(fn ($n) => trim($n))->filter()->unique()->all();
        if ($ptNames === [] || $serviceNames === []) {
            throw new \InvalidArgumentException('practitioner_types and services are required.');
        }
        $ptUuids = PractitionerType::whereIn('name', $ptNames)->pluck('uuid')->all();
        $serviceUuids = Service::whereIn('name', $serviceNames)->pluck('uuid')->all();
        if (count($ptUuids) !== count($ptNames) || count($serviceUuids) !== count($serviceNames)) {
            throw new \InvalidArgumentException('Unknown practitioner type or service name.');
        }
        $catalog = app(MaterialCatalogService::class);
        if (! $catalog->servicesAllowedForTypes($ptUuids, $serviceUuids)) {
            throw new \InvalidArgumentException('Each service must be allowed for at least one selected practitioner type.');
        }
        $catalog->syncLinks($item, $ptUuids, $serviceUuids);
    }

    private function upsertSale(array $row): string
    {
        $patient = Patient::where('email', $row['patient_email'])->first();
        $doctor = Doctor::where('email', $row['doctor_email'])->first();
        $service = Service::where('name', $row['service_name'])->first();
        if (! $patient || ! $doctor || ! $service) {
            throw new \InvalidArgumentException('patient_email, doctor_email and service_name must match existing records.');
        }
        $file = PatientFile::getOrCreate($patient->id, $doctor->id);
        $amount = (float) ($row['payment_amount'] ?: $row['service_price'] ?: $service->price);
        $method = strtolower($row['payment_method'] ?: 'cash');
        if (! in_array($method, ['cash', 'visa'], true)) {
            $method = 'cash';
        }
        $date = $row['date'] ?: now()->toDateString();

        SessionRecord::create([
            'patient_file_id'        => $file->id,
            'date'                   => $date,
            'service_id'             => $service->id,
            'service_name'           => $service->name,
            'service_price'          => $amount,
            'discount_amount'        => 0,
            'total_materials_cost'   => 0,
            'net_profit'             => $amount,
            'performed_by'           => $row['performed_by'] ?: 'Import',
            'notes'                  => $row['notes'] ?: 'Imported sale',
            'payment_method'         => $method,
            'payment_amount'         => $amount,
            'payment_confirmed_at'   => now(),
            'clinical_confirmed_at'  => now(),
        ]);

        return 'created';
    }

    /** @return iterable<int, list<mixed>> */
    private function exportRows(string $entity): iterable
    {
        if ($entity === 'patients') {
            foreach (Patient::orderBy('name')->get() as $p) {
                yield [$p->name, $p->email, $p->phone, $p->date_of_birth?->toDateString(), $p->address, $p->emergency_contact, $p->notes];
            }
        } elseif ($entity === 'doctors') {
            foreach (Doctor::orderBy('name')->get() as $d) {
                yield [$d->name, $d->email, $d->phone, $d->specialty, $d->experience, $d->qualifications, $d->license_number];
            }
        } elseif ($entity === 'services') {
            foreach (Service::orderBy('name')->get() as $s) {
                yield [$s->name, $s->category, $s->duration, $s->price, $s->description, $s->popular ? 'yes' : 'no'];
            }
        } elseif ($entity === 'materials') {
            foreach (MaterialOrTool::with(['practitionerTypes', 'services'])->orderBy('name')->get() as $m) {
                yield [
                    $m->name, $m->type, $m->unit_price, $m->unit, $m->stock_quantity, $m->supplier, $m->notes,
                    $m->practitionerTypes->pluck('name')->implode(', '),
                    $m->services->pluck('name')->implode(', '),
                ];
            }
        } elseif ($entity === 'sales') {
            foreach (SessionRecord::with(['patientFile.patient', 'patientFile.doctor'])->orderByDesc('date')->get() as $s) {
                yield [
                    $s->date->toDateString(),
                    $s->patientFile?->patient?->email,
                    $s->patientFile?->doctor?->email,
                    $s->service_name,
                    $s->service_price,
                    $s->payment_amount ?? $s->service_price,
                    $s->payment_method,
                    $s->performed_by,
                    $s->notes,
                ];
            }
        }
    }

    private function exampleRow(string $entity): array
    {
        return match ($entity) {
            'patients'  => ['Jane Doe', 'jane@example.com', '01000000000', '1990-01-15', 'Cairo', 'John Doe 01011111111', ''],
            'doctors'   => ['Dr. Sara Ahmed', 'sara@clinic.com', '01022222222', 'Dermatology', '8', 'MD', 'LIC-100'],
            'services'  => ['Facial Treatment', 'Face', '60', '1500', 'Deep cleanse facial', 'yes'],
            'materials' => ['Hyaluronic Acid', 'material', '50', 'ml', '20', 'Supplier Co', '', 'Dermatologist', 'Facial Treatment'],
            'sales'     => [now()->toDateString(), 'jane@example.com', 'sara@clinic.com', 'Facial Treatment', '1500', '1500', 'cash', 'Jessica Smith', ''],
            default     => [],
        };
    }

    private function mapColumns(array $headerRow, array $headers): array
    {
        $map = [];
        foreach ($headerRow as $col => $label) {
            $key = strtolower(trim(str_replace(' ', '_', (string) $label)));
            if (in_array($key, $headers, true)) {
                $map[$key] = $col;
            }
        }
        foreach ($headers as $i => $header) {
            $map[$header] ??= chr(ord('A') + $i);
        }

        return $map;
    }

    private function isEmptyRow(array $mapped): bool
    {
        return collect($mapped)->every(fn ($v) => $v === '');
    }

    private function assertEntity(string $entity): void
    {
        if (! in_array($entity, self::ENTITIES, true)) {
            abort(404, 'Unknown import entity.');
        }
    }

    private function download(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
