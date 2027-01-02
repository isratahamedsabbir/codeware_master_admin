<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CrmSync;
use App\Services\Crm\CrmInbound;
use App\Services\Crm\CrmPayload;
use App\Support\Crm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/** What the external CRM calls: read a resource, or create/update one record of it. */
class CrmController extends Controller
{
    public function index(Request $request, string $resource): JsonResponse
    {
        $resource = Str::singular($resource);
        abort_unless(Crm::shares($resource), 403, "Sharing {$resource}s with the CRM is switched off.");

        $filters = $request->validate([
            'updated_since' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);

        $records = Crm::query($resource)
            ->when($filters['updated_since'] ?? null, fn ($q, $since) => $q
                ->where('updated_at', '>=', Carbon::parse($since)->setTimezone(config('app.timezone'))))
            ->orderBy('updated_at')->orderBy('id')
            ->paginate((int) ($filters['per_page'] ?? 50));

        return response()->json([
            'data' => $records->getCollection()->map(fn ($record) => CrmPayload::make($record))->all(),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'per_page' => $records->perPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    public function show(string $resource, int $id): JsonResponse
    {
        $resource = Str::singular($resource);
        abort_unless(Crm::shares($resource), 403, "Sharing {$resource}s with the CRM is switched off.");

        return response()->json(['data' => CrmPayload::make(Crm::query($resource)->findOrFail($id))]);
    }

    public function store(Request $request, CrmInbound $inbound, string $resource): JsonResponse
    {
        $resource = Str::singular($resource);
        abort_unless(Crm::accepts($resource), 403, "Changing {$resource}s from the CRM is switched off.");

        try {
            [$record, $created] = $inbound->upsert($resource, $request->all());
        } catch (ValidationException $e) {
            CrmSync::received($resource, null, "{$resource}.upsert", 422, $e->getMessage());

            throw $e;
        } catch (HttpExceptionInterface $e) {
            CrmSync::received($resource, null, "{$resource}.upsert", $e->getStatusCode(), $e->getMessage());

            throw $e;
        }

        $code = $created ? 201 : 200;
        CrmSync::received($resource, (int) $record->getKey(), $resource.($created ? '.created' : '.updated'), $code);

        return response()->json(['data' => CrmPayload::make($record)], $code);
    }
}
