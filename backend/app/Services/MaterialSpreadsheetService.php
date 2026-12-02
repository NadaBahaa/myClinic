<?php

namespace App\Services;

use App\Models\MaterialOrTool;
use App\Models\PractitionerType;
use App\Models\Service;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MaterialSpreadsheetService
{
    private const HEADERS = [
        'name', 'type', 'unit_price', 'unit', 'stock_quantity', 'supplier', 'notes',
        'practitioner_types', 'services',
    ];

    public function __construct(private readonly MaterialCatalogService $catalog)
    {
    }

    public function export(User $user): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADERS, null, 'A1');

        $row = 2;
        foreach ($this->catalog->visibleQuery($user)->orderBy('name')->get() as $item) {
            $sheet->fromArray([
                $item->name,
                $item->type,
                $item->unit_price,
                $item->unit,
                $item->type === 'material' ? $item->stock_quantity : '',
                $item->supplier ?? '',
                $item->notes ?? '',
                $item->practitionerTypes->pluck('name')->implode(', '),
                $item->services->pluck('name')->implode(', '),
            ], null, "A{$row}");
            $row++;
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, 'materials-tools-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @return array{created: int, updated: int, skipped: int, errors: string[]}
     */
    public function import(UploadedFile $file, User $user): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $rows        = $spreadsheet->getActiveSheet()->toArray(null, true, true, true);

        if (empty($rows)) {
            return ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => ['Spreadsheet is empty.']];
        }

        $headerRow = array_shift($rows);
        $columns   = $this->mapColumns($headerRow);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors  = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $name = trim((string) ($row[$columns['name']] ?? ''));
            if ($name === '') {
                $skipped++;
                continue;
            }

            $type = strtolower(trim((string) ($row[$columns['type']] ?? 'material')));
            if (! in_array($type, ['material', 'tool'], true)) {
                $errors[] = "Row {$line}: invalid type \"{$type}\".";
                $skipped++;
                continue;
            }

            $ptNames = $this->splitNames((string) ($row[$columns['practitioner_types']] ?? ''));
            $serviceNames = $this->splitNames((string) ($row[$columns['services']] ?? ''));
            if ($user->role === 'doctor') {
                $own = $user->loadMissing(['doctor.practitionerType', 'practitionerType']);
                $ownName = $own->doctor?->practitionerType?->name ?? $own->practitionerType?->name;
                if (! $ownName) {
                    $errors[] = "Row {$line}: your account has no practitioner type.";
                    $skipped++;
                    continue;
                }
                $ptNames = [$ownName];
            }
            if ($ptNames === [] || $serviceNames === []) {
                $errors[] = "Row {$line}: practitioner_types and services are required.";
                $skipped++;
                continue;
            }

            $ptUuids = PractitionerType::whereIn('name', $ptNames)->pluck('uuid')->all();
            $serviceUuids = Service::whereIn('name', $serviceNames)->pluck('uuid')->all();
            if (count($ptUuids) !== count($ptNames) || count($serviceUuids) !== count($serviceNames)) {
                $errors[] = "Row {$line}: unknown practitioner type or service name.";
                $skipped++;
                continue;
            }
            if (! $this->catalog->servicesAllowedForTypes($ptUuids, $serviceUuids)) {
                $errors[] = "Row {$line}: services are not allowed for the selected practitioner types.";
                $skipped++;
                continue;
            }

            $unitPrice = (float) ($row[$columns['unit_price']] ?? 0);
            if ($unitPrice < 0) {
                $errors[] = "Row {$line}: unit_price cannot be negative.";
                $skipped++;
                continue;
            }

            $data = [
                'name'           => $name,
                'type'           => $type,
                'unit_price'     => $unitPrice,
                'unit'           => trim((string) ($row[$columns['unit']] ?? 'ml')) ?: 'ml',
                'stock_quantity' => $type === 'material' ? max(0, (int) ($row[$columns['stock_quantity']] ?? 0)) : null,
                'supplier'       => trim((string) ($row[$columns['supplier']] ?? '')) ?: null,
                'notes'          => trim((string) ($row[$columns['notes']] ?? '')) ?: null,
            ];

            $existing = MaterialOrTool::where('name', $name)->where('type', $type)->first();
            if ($existing && ! $this->catalog->userCanAccess($user, $existing)) {
                $errors[] = "Row {$line}: you cannot update this item.";
                $skipped++;
                continue;
            }
            if ($existing) {
                $existing->update($data);
                $this->catalog->syncLinks($existing, $ptUuids, $serviceUuids);
                $updated++;
            } else {
                $item = MaterialOrTool::create($data);
                $this->catalog->syncLinks($item, $ptUuids, $serviceUuids);
                $created++;
            }
        }

        return compact('created', 'updated', 'skipped', 'errors');
    }

    /** @return list<string> */
    private function splitNames(string $raw): array
    {
        return collect(preg_split('/[,;]+/', $raw) ?: [])
            ->map(fn ($n) => trim($n))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $headerRow
     * @return array<string, string>
     */
    private function mapColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $col => $label) {
            $key = strtolower(trim(str_replace(' ', '_', (string) $label)));
            if (in_array($key, self::HEADERS, true)) {
                $map[$key] = $col;
            }
        }

        foreach (self::HEADERS as $header) {
            $map[$header] ??= chr(ord('A') + array_search($header, self::HEADERS, true));
        }

        return $map;
    }
}
