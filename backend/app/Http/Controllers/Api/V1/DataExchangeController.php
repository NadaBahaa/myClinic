<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\DataExchangeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DataExchangeController extends Controller
{
    public function __construct(private readonly DataExchangeService $exchange)
    {
    }

    public function template(string $entity)
    {
        $this->authorizeExchange('export', $entity);

        return $this->exchange->template($entity);
    }

    public function export(string $entity)
    {
        $this->authorizeExchange('export', $entity);

        return $this->exchange->export($entity);
    }

    public function import(Request $request, string $entity): JsonResponse
    {
        $this->authorizeExchange('import', $entity);
        $request->validate(['file' => 'required|file|max:5120']);

        return response()->json([
            'message' => 'Import completed',
            ...$this->exchange->import($entity, $request->file('file')),
        ]);
    }

    private function authorizeExchange(string $action, string $entity): void
    {
        $role = request()->user()?->role;
        if ($action === 'import') {
            if ($entity === 'sales') {
                if (! in_array($role, ['admin', 'superadmin', 'accountant'], true)) {
                    abort(403);
                }

                return;
            }
            if (! in_array($role, ['admin', 'superadmin', 'assistant'], true)) {
                abort(403);
            }

            return;
        }
        if (! in_array($role, ['admin', 'superadmin', 'assistant', 'accountant', 'doctor'], true)) {
            abort(403);
        }
    }
}
