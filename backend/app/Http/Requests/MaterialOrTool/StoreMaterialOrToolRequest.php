<?php

namespace App\Http\Requests\MaterialOrTool;

use App\Services\MaterialCatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreMaterialOrToolRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['admin', 'superadmin', 'doctor', 'assistant'], true);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name'     => is_string($this->name) ? trim($this->name) : $this->name,
            'unit'     => is_string($this->unit) ? trim($this->unit) : $this->unit,
            'supplier' => is_string($this->supplier) ? trim($this->supplier) : $this->supplier,
        ]);
    }

    public function rules(): array
    {
        $type = $this->input('type');

        return [
            'name' => [
                'required', 'string', 'min:2', 'max:150',
                Rule::unique('materials_tools', 'name')->where(fn ($q) => $q->where('type', $type)->whereNull('deleted_at')),
            ],
            'type'          => 'required|in:material,tool',
            'unitPrice'     => 'required|numeric|min:0|max:999999.99',
            'unit'          => 'required|string|min:1|max:30',
            'stockQuantity' => $type === 'tool' ? 'nullable|integer|min:0|max:1000000' : 'required|integer|min:0|max:1000000',
            'supplier'      => 'nullable|string|max:150',
            'notes'         => 'nullable|string|max:500',
            'practitionerTypeIds'   => 'required|array|min:1',
            'practitionerTypeIds.*' => 'required|string|exists:practitioner_types,uuid',
            'serviceIds'            => 'required|array|min:1',
            'serviceIds.*'          => 'required|string|exists:services,uuid',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $user = $this->user();
            $catalog = app(MaterialCatalogService::class);
            $typeIds = array_values(array_unique($this->input('practitionerTypeIds', [])));
            $serviceIds = array_values(array_unique($this->input('serviceIds', [])));

            if ($user?->role === 'doctor') {
                $user->loadMissing(['doctor.practitionerType', 'practitionerType']);
                $ownTypeUuid = $user->doctor?->practitionerType?->uuid ?? $user->practitionerType?->uuid;
                if (! $ownTypeUuid) {
                    $v->errors()->add('practitionerTypeIds', 'Your account has no practitioner type, so inventory cannot be created.');

                    return;
                }
                sort($typeIds);
                $expected = [$ownTypeUuid];
                if ($typeIds !== $expected) {
                    $v->errors()->add('practitionerTypeIds', 'Doctors may only assign materials to their own profession.');
                }
            }

            if ($typeIds && $serviceIds && ! $catalog->servicesAllowedForTypes($typeIds, $serviceIds)) {
                $v->errors()->add('serviceIds', 'Each service must be allowed for at least one selected practitioner type.');
            }
        });
    }
}
