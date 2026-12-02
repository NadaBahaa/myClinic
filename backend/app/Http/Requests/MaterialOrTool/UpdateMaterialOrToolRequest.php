<?php

namespace App\Http\Requests\MaterialOrTool;

use App\Models\MaterialOrTool;
use App\Services\MaterialCatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateMaterialOrToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'superadmin', 'assistant', 'doctor'], true);
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('name')) {
            $this->merge(['name' => is_string($this->name) ? trim($this->name) : $this->name]);
        }
        if ($this->has('unit')) {
            $this->merge(['unit' => is_string($this->unit) ? trim($this->unit) : $this->unit]);
        }
        if ($this->has('supplier')) {
            $this->merge(['supplier' => is_string($this->supplier) ? trim($this->supplier) : $this->supplier]);
        }
    }

    public function rules(): array
    {
        $routeUuid = $this->route('uuid') ?? $this->route('materials_tool') ?? $this->route('material_or_tool');
        $item = $routeUuid instanceof MaterialOrTool
            ? $routeUuid
            : MaterialOrTool::where('uuid', $routeUuid)->first();
        $type = $this->input('type', $item?->type);
        $ignoreId = $item?->id;

        return [
            'name' => [
                'sometimes', 'string', 'min:2', 'max:150',
                Rule::unique('materials_tools', 'name')
                    ->where(fn ($q) => $q->where('type', $type)->whereNull('deleted_at'))
                    ->ignore($ignoreId),
            ],
            'type'          => 'sometimes|in:material,tool',
            'unitPrice'     => 'sometimes|numeric|min:0|max:999999.99',
            'unit'          => 'sometimes|string|min:1|max:30',
            'stockQuantity' => $type === 'tool' ? 'nullable|integer|min:0|max:1000000' : 'sometimes|integer|min:0|max:1000000',
            'supplier'      => 'nullable|string|max:150',
            'notes'         => 'nullable|string|max:500',
            'practitionerTypeIds'   => 'sometimes|array|min:1',
            'practitionerTypeIds.*' => 'required|string|exists:practitioner_types,uuid',
            'serviceIds'            => 'sometimes|array|min:1',
            'serviceIds.*'          => 'required|string|exists:services,uuid',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $user = $this->user();
            $catalog = app(MaterialCatalogService::class);
            $typeIds = $this->input('practitionerTypeIds');
            $serviceIds = $this->input('serviceIds');

            if ($user?->role === 'doctor' && ($this->has('practitionerTypeIds') || $this->has('serviceIds'))) {
                $ownTypeUuid = $user->loadMissing(['doctor.practitionerType', 'practitionerType'])
                    ->doctor?->practitionerType?->uuid ?? $user->practitionerType?->uuid;
                if ($this->has('practitionerTypeIds')) {
                    $assigned = array_values(array_unique($typeIds ?? []));
                    sort($assigned);
                    $expected = [$ownTypeUuid];
                    if ($assigned !== $expected) {
                        $v->errors()->add('practitionerTypeIds', 'Doctors may only assign materials to their own profession.');
                    }
                }
            }

            if (is_array($typeIds) && is_array($serviceIds) && ! $catalog->servicesAllowedForTypes($typeIds, $serviceIds)) {
                $v->errors()->add('serviceIds', 'Each service must be allowed for at least one selected practitioner type.');
            }
        });
    }
}
