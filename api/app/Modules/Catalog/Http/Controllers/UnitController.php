<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Core\Database\Like;
use App\Core\Http\PerPage;
use App\Modules\Catalog\Http\Requests\UnitRequest;
use App\Modules\Catalog\Http\Resources\UnitResource;
use App\Modules\Catalog\Models\Unit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Unità di misura (solo admin: permesso manage-catalog sulle rotte).
 *
 * Non si eliminano: si disattivano. I decimali di un'unità usata da almeno un
 * articolo non si possono cambiare (UnitRequest).
 */
class UnitController
{
    /**
     * GET /api/v1/units
     *
     * Filtri: filter[search] (sigla, nome), filter[is_active]. Ordinamenti: code, name.
     * Ogni unità riporta il numero di articoli che la usano.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $units = QueryBuilder::for(Unit::query()->withCount('articles'))
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = Like::contains($value);
                    $query->where(fn (Builder $q) => $q->where('code', 'like', $term)->orWhere('name', 'like', $term));
                }),
                AllowedFilter::exact('is_active'),
            )
            ->allowedSorts('code', 'name')
            ->defaultSort('code')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return UnitResource::collection($units);
    }

    /**
     * POST /api/v1/units
     */
    public function store(UnitRequest $request): JsonResponse
    {
        $unit = Unit::query()->create([...$request->validated(), 'is_active' => true]);

        return (new UnitResource($unit->loadCount('articles')))->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/units/{unit}
     */
    public function update(UnitRequest $request, Unit $unit): UnitResource
    {
        $unit->update($request->validated());

        return new UnitResource($unit->loadCount('articles'));
    }

    /**
     * POST /api/v1/units/{unit}/activate
     */
    public function activate(Unit $unit): UnitResource
    {
        $unit->update(['is_active' => true]);

        return new UnitResource($unit->loadCount('articles'));
    }

    /**
     * POST /api/v1/units/{unit}/deactivate
     */
    public function deactivate(Unit $unit): UnitResource
    {
        $unit->update(['is_active' => false]);

        return new UnitResource($unit->loadCount('articles'));
    }
}
