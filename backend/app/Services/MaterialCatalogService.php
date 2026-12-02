<?php

namespace App\Services;

use App\Models\MaterialOrTool;
use App\Models\PractitionerType;
use App\Models\Service;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class MaterialCatalogService
{
    public function practitionerTypeIdFor(User $user): ?int
    {
        $user->loadMissing(['doctor']);

        return $user->doctor?->practitioner_type_id ?: $user->practitioner_type_id;
    }

    public function visibleQuery(User $user): Builder
    {
        $query = MaterialOrTool::query()->with(['practitionerTypes', 'services']);

        if (in_array($user->role, ['admin', 'superadmin', 'assistant', 'accountant'], true)) {
            return $query;
        }

        if ($user->role === 'doctor') {
            $ptId = $this->practitionerTypeIdFor($user);
            if (! $ptId) {
                return $query->whereRaw('1 = 0');
            }

            return $query->whereHas(
                'practitionerTypes',
                fn (Builder $q) => $q->where('practitioner_types.id', $ptId)
            );
        }

        return $query->whereRaw('1 = 0');
    }

    public function userCanAccess(User $user, MaterialOrTool $item): bool
    {
        if (in_array($user->role, ['admin', 'superadmin', 'assistant', 'accountant'], true)) {
            return true;
        }

        if ($user->role !== 'doctor') {
            return false;
        }

        $ptId = $this->practitionerTypeIdFor($user);
        if (! $ptId) {
            return false;
        }

        $item->loadMissing('practitionerTypes');

        return $item->practitionerTypes->contains('id', $ptId);
    }

    /**
     * @param  list<string>  $practitionerTypeUuids
     * @param  list<string>  $serviceUuids
     */
    public function syncLinks(MaterialOrTool $item, array $practitionerTypeUuids, array $serviceUuids): void
    {
        $ptIds = PractitionerType::whereIn('uuid', $practitionerTypeUuids)->pluck('id');
        $serviceIds = Service::whereIn('uuid', $serviceUuids)->pluck('id');

        $item->practitionerTypes()->sync($ptIds);
        $item->services()->sync(
            $serviceIds->mapWithKeys(fn ($id) => [$id => ['default_quantity' => 1]])->all()
        );
    }

    /**
     * @param  list<string>  $serviceUuids
     */
    public function servicesAllowedForTypes(array $practitionerTypeUuids, array $serviceUuids): bool
    {
        if ($serviceUuids === [] || $practitionerTypeUuids === []) {
            return false;
        }

        $ptIds = PractitionerType::whereIn('uuid', $practitionerTypeUuids)->pluck('id');
        $okCount = Service::whereIn('uuid', $serviceUuids)
            ->whereHas('practitionerTypes', fn (Builder $q) => $q->whereIn('practitioner_types.id', $ptIds))
            ->count();

        return $okCount === count(array_unique($serviceUuids));
    }
}
