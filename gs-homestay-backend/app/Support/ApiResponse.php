<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Format response standar:
 *   sukses : {"message": "...", "data": ...}
 *   daftar : {"data": [...], "meta": {current_page,last_page,per_page,total,from,to}}
 *   galat  : {"message": "..."}
 */
final class ApiResponse
{
    public static function ok(mixed $data = null, string $message = 'OK', int $status = 200): JsonResponse
    {
        if ($data instanceof JsonResource) {
            $data = $data->resolve(request());
        }

        return response()->json(['message' => $message, 'data' => $data], $status);
    }

    public static function error(string $message, int $status, array $extra = []): JsonResponse
    {
        return response()->json(array_merge(['message' => $message], $extra), $status);
    }

    /**
     * @param class-string<JsonResource> $resourceClass
     */
    public static function paginated(LengthAwarePaginator $paginator, string $resourceClass): JsonResponse
    {
        $request = request();

        return response()->json([
            'data' => $paginator->getCollection()
                ->map(fn ($model) => (new $resourceClass($model))->resolve($request))
                ->values()
                ->all(),
            'meta' => self::meta($paginator),
        ]);
    }

    /** per_page: bawaan $bawaan, dibatasi 1..100 (nilai di luar rentang dipotong, bukan ditolak) */
    public static function perPage(\Illuminate\Http\Request $request, int $bawaan = 10): int
    {
        return min(max((int) $request->input('per_page', $bawaan), 1), 100);
    }

    /** Tepat 6 field meta pagination */
    public static function meta(LengthAwarePaginator $paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem(),
            'to' => $paginator->lastItem(),
        ];
    }
}
