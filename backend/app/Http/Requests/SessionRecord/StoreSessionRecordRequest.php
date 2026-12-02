<?php

namespace App\Http\Requests\SessionRecord;

use App\Models\MaterialOrTool;
use App\Services\MaterialCatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreSessionRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user();
    }

    public function rules(): array
    {
        return [
            'date'                          => 'required|date',
            'serviceId'                     => 'nullable|string|exists:services,uuid',
            'serviceName'                   => 'required|string|max:150',
            'servicePrice'                  => 'required|numeric|min:0|max:999999.99',
            'performedBy'                   => 'required|string|max:150',
            'notes'                         => 'nullable|string|max:2000',
            'appointmentId'                 => 'nullable|string|exists:appointments,uuid',
            'materialsUsed'                 => 'nullable|array|max:100',
            'materialsUsed.*.materialId'    => 'required|string|exists:materials_tools,uuid',
            'materialsUsed.*.quantity'      => 'required|numeric|min:0.001|max:100000',
            'materialsUsed.*.unitPrice'     => 'required|numeric|min:0|max:999999.99',
            'couponCode'                    => 'nullable|string|max:64',
            'originalServicePrice'          => 'nullable|numeric|min:0|max:999999.99',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $user = $this->user();
            if (! $user) {
                return;
            }
            $catalog = app(MaterialCatalogService::class);
            foreach ($this->input('materialsUsed', []) as $i => $row) {
                $id = $row['materialId'] ?? null;
                if (! $id) {
                    continue;
                }
                $item = MaterialOrTool::where('uuid', $id)->first();
                if ($item && ! $catalog->userCanAccess($user, $item)) {
                    $v->errors()->add("materialsUsed.$i.materialId", 'This material is not available for your profession.');
                }
            }
        });
    }
}
