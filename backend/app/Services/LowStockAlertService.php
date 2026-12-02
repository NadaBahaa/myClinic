<?php

namespace App\Services;

use App\Models\MaterialOrTool;
use App\Models\Setting;
use App\Models\StaffNotification;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class LowStockAlertService
{
    public function threshold(): int
    {
        $value = (int) Setting::get('low_stock_threshold', 5);

        return max(0, min(10000, $value));
    }

    /**
     * After stock changes, notify admins and relevant doctors if below threshold.
     */
    public function checkAndNotify(MaterialOrTool $material): void
    {
        $material->refresh();

        if ($material->type !== 'material' || $material->stock_quantity === null) {
            return;
        }

        $threshold = $this->threshold();
        if ((int) $material->stock_quantity > $threshold) {
            return;
        }

        $recipients = $this->recipientsFor($material);
        if ($recipients->isEmpty()) {
            return;
        }

        $title = 'Low stock: '.$material->name;
        $body = sprintf(
            '%s is at %s %s (threshold: %s). Please restock.',
            $material->name,
            $material->stock_quantity,
            $material->unit ?: 'units',
            $threshold
        );

        foreach ($recipients as $user) {
            if ($this->hasRecentUnreadAlert($user->id, $material->uuid)) {
                continue;
            }

            StaffNotification::create([
                'user_id' => $user->id,
                'type'    => 'low_stock',
                'title'   => $title,
                'body'    => $body,
                'data'    => [
                    'materialId'   => $material->uuid,
                    'materialName' => $material->name,
                    'stockLeft'    => $material->stock_quantity,
                    'threshold'    => $threshold,
                    'unit'         => $material->unit,
                ],
            ]);
        }

        Log::info('Low stock alerts created', [
            'material' => $material->uuid,
            'stock'    => $material->stock_quantity,
            'threshold'=> $threshold,
            'users'    => $recipients->pluck('id')->all(),
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function recipientsFor(MaterialOrTool $material)
    {
        $admins = User::query()
            ->whereIn('role', ['admin', 'superadmin'])
            ->where('is_active', true)
            ->get();

        $doctors = User::query()
            ->where('role', 'doctor')
            ->where('is_active', true)
            ->with('doctor')
            ->get()
            ->filter(fn (User $u) => app(MaterialCatalogService::class)->userCanAccess($u, $material));

        // If material has no practitioner-type links, still notify all doctors
        $material->loadMissing('practitionerTypes');
        if ($material->practitionerTypes->isEmpty()) {
            $doctors = User::query()
                ->where('role', 'doctor')
                ->where('is_active', true)
                ->get();
        }

        return $admins->concat($doctors)->unique('id')->values();
    }

    private function hasRecentUnreadAlert(int $userId, string $materialUuid): bool
    {
        return StaffNotification::query()
            ->where('user_id', $userId)
            ->where('type', 'low_stock')
            ->whereNull('read_at')
            ->where('created_at', '>=', now()->subDay())
            ->where('data->materialId', $materialUuid)
            ->exists();
    }
}
