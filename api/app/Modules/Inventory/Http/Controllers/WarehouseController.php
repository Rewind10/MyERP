<?php

namespace App\Modules\Inventory\Http\Controllers;

use App\Core\Http\PerPage;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Exceptions\WarehouseInUseException;
use App\Modules\Inventory\Http\Requests\WarehouseRequest;
use App\Modules\Inventory\Http\Resources\WarehouseResource;
use App\Modules\Inventory\Models\Warehouse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Anagrafica dei magazzini (solo admin: permesso manage-warehouses sulle rotte).
 *
 * I magazzini non si eliminano: si disattivano. Un magazzino con utenti attivi
 * assegnati non può essere disattivato (409 warehouse_in_use).
 */
class WarehouseController
{
    /**
     * GET /api/v1/warehouses
     *
     * Filtri: filter[search] (codice, nome, città), filter[is_active], filter[city].
     * Ordinamenti: code, name, city.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $warehouses = QueryBuilder::for(Warehouse::class)
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $value).'%';
                    $query->where(fn (Builder $q) => $q
                        ->where('code', 'like', $term)
                        ->orWhere('name', 'like', $term)
                        ->orWhere('city', 'like', $term));
                }),
                AllowedFilter::exact('is_active'),
                AllowedFilter::exact('city'),
            )
            ->allowedSorts('code', 'name', 'city')
            ->defaultSort('code')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return WarehouseResource::collection($warehouses);
    }

    /**
     * GET /api/v1/warehouses/{warehouse}
     */
    public function show(Warehouse $warehouse): WarehouseResource
    {
        return new WarehouseResource($warehouse);
    }

    /**
     * POST /api/v1/warehouses
     */
    public function store(WarehouseRequest $request): JsonResponse
    {
        $warehouse = Warehouse::query()->create([...$request->validated(), 'is_active' => true]);

        return (new WarehouseResource($warehouse))->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/warehouses/{warehouse}
     */
    public function update(WarehouseRequest $request, Warehouse $warehouse): WarehouseResource
    {
        $warehouse->update($request->validated());

        return new WarehouseResource($warehouse);
    }

    /**
     * POST /api/v1/warehouses/{warehouse}/activate
     */
    public function activate(Warehouse $warehouse): WarehouseResource
    {
        $warehouse->update(['is_active' => true]);

        return new WarehouseResource($warehouse);
    }

    /**
     * POST /api/v1/warehouses/{warehouse}/deactivate
     *
     * Rifiutata se il magazzino ha utenti attivi: andrebbero prima spostati o disattivati.
     * Il conteggio è chiesto al modulo Identity tramite il suo contratto.
     *
     * @throws WarehouseInUseException
     */
    public function deactivate(Warehouse $warehouse, UserDirectory $users): WarehouseResource
    {
        $activeUsers = $users->countActiveInWarehouse($warehouse->id);
        if ($activeUsers > 0) {
            throw new WarehouseInUseException($activeUsers);
        }

        $warehouse->update(['is_active' => false]);

        return new WarehouseResource($warehouse);
    }
}
