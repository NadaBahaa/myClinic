<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialOrTool\StoreMaterialOrToolRequest;
use App\Http\Requests\MaterialOrTool\UpdateMaterialOrToolRequest;
use App\Http\Resources\MaterialOrToolResource;
use App\Models\MaterialOrTool;
use App\Services\MaterialCatalogService;
use App\Services\MaterialSpreadsheetService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MaterialOrToolController extends Controller
{
    public function __construct(
        private readonly MaterialSpreadsheetService $spreadsheet,
        private readonly MaterialCatalogService $catalog,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $this->authorize('viewAny', MaterialOrTool::class);

        $query = $this->catalog->visibleQuery($request->user());

        if ($type = $request->query('type')) {
            if (! in_array($type, ['material', 'tool'], true)) {
                abort(422, 'Type must be material or tool.');
            }
            $query->where('type', $type);
        }
        if ($search = $request->query('search')) {
            $search = trim((string) $search);
            if (strlen($search) > 150) {
                abort(422, 'Search is too long.');
            }
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('supplier', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        return response()->json(MaterialOrToolResource::collection($query->orderBy('name')->get()));
    }

    public function store(StoreMaterialOrToolRequest $request): JsonResponse
    {
        $this->authorize('create', MaterialOrTool::class);

        $item = MaterialOrTool::create([
            'name'           => $request->name,
            'type'           => $request->type,
            'unit_price'     => $request->unitPrice,
            'unit'           => $request->unit,
            'stock_quantity' => $request->type === 'tool' ? null : $request->stockQuantity,
            'supplier'       => $request->supplier ?: null,
            'notes'          => $request->notes ?: null,
        ]);

        $this->catalog->syncLinks(
            $item,
            $request->input('practitionerTypeIds', []),
            $request->input('serviceIds', [])
        );

        $item->load(['practitionerTypes', 'services']);

        return response()->json(new MaterialOrToolResource($item), 201);
    }

    public function show(string $uuid): JsonResponse
    {
        $item = MaterialOrTool::where('uuid', $uuid)->with(['practitionerTypes', 'services'])->firstOrFail();
        $this->authorize('view', $item);

        return response()->json(new MaterialOrToolResource($item));
    }

    public function update(UpdateMaterialOrToolRequest $request, string $uuid): JsonResponse
    {
        $item = MaterialOrTool::where('uuid', $uuid)->firstOrFail();
        $this->authorize('update', $item);

        $data = [];
        if ($request->has('name'))          $data['name']           = $request->name;
        if ($request->has('type'))          $data['type']           = $request->type;
        if ($request->has('unitPrice'))     $data['unit_price']     = $request->unitPrice;
        if ($request->has('unit'))          $data['unit']           = $request->unit;
        if ($request->has('stockQuantity')) $data['stock_quantity'] = $request->type === 'tool' || $item->type === 'tool' ? null : $request->stockQuantity;
        if ($request->has('supplier'))      $data['supplier']       = $request->supplier ?: null;
        if ($request->has('notes'))         $data['notes']          = $request->notes ?: null;

        $item->update($data);

        if (array_key_exists('stock_quantity', $data)) {
            app(\App\Services\LowStockAlertService::class)->checkAndNotify($item->fresh());
        }

        if ($request->has('practitionerTypeIds') || $request->has('serviceIds')) {
            $item->loadMissing(['practitionerTypes', 'services']);
            $this->catalog->syncLinks(
                $item,
                $request->input('practitionerTypeIds', $item->practitionerTypes->pluck('uuid')->all()),
                $request->input('serviceIds', $item->services->pluck('uuid')->all())
            );
        }

        $item->load(['practitionerTypes', 'services']);

        return response()->json(new MaterialOrToolResource($item));
    }

    public function destroy(string $uuid): JsonResponse
    {
        $item = MaterialOrTool::where('uuid', $uuid)->firstOrFail();
        $this->authorize('delete', $item);
        $item->delete();

        return response()->json(['message' => 'Item deleted']);
    }

    public function exportSpreadsheet()
    {
        $this->authorize('export', MaterialOrTool::class);

        return $this->spreadsheet->export(request()->user());
    }

    public function importSpreadsheet(Request $request): JsonResponse
    {
        $this->authorize('import', MaterialOrTool::class);

        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $result = $this->spreadsheet->import($request->file('file'), $request->user());

        return response()->json([
            'message' => 'Import completed',
            ...$result,
        ]);
    }
}
