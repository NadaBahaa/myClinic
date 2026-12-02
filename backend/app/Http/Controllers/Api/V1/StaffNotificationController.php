<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\StaffNotificationResource;
use App\Models\StaffNotification;
use Illuminate\Http\JsonResponse;

class StaffNotificationController extends Controller
{
    public function index(): JsonResponse
    {
        $items = StaffNotification::where('user_id', request()->user()->id)
            ->latest()
            ->limit(50)
            ->get();

        return response()->json(StaffNotificationResource::collection($items));
    }

    public function markRead(string $uuid): JsonResponse
    {
        $item = StaffNotification::where('uuid', $uuid)
            ->where('user_id', request()->user()->id)
            ->firstOrFail();
        $item->update(['read_at' => now()]);

        return response()->json(new StaffNotificationResource($item->fresh()));
    }

    public function markAllRead(): JsonResponse
    {
        StaffNotification::where('user_id', request()->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read']);
    }
}
