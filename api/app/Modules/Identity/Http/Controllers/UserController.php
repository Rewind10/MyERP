<?php

namespace App\Modules\Identity\Http\Controllers;

use App\Core\Http\PerPage;
use App\Modules\Identity\Actions\CreateUser;
use App\Modules\Identity\Actions\ResetUserPassword;
use App\Modules\Identity\Actions\SetUserActive;
use App\Modules\Identity\Actions\UpdateUser;
use App\Modules\Identity\Data\UserData;
use App\Modules\Identity\Enums\UserRole;
use App\Modules\Identity\Http\Requests\UserRequest;
use App\Modules\Identity\Http\Resources\UserCollection;
use App\Modules\Identity\Http\Resources\UserResource;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserProfile;
use App\Modules\Identity\Policies\UserPolicy;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\AllowedSort;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Gestione degli utenti (anagrafica Utenti).
 *
 * Ogni endpoint verifica i permessi con UserPolicy: su gestisce gli admin,
 * admin gestisce agent e operator. L'elenco mostra solo gli utenti gestibili.
 */
class UserController
{
    /**
     * GET /api/v1/users
     *
     * Filtri: filter[search] (nome, cognome, email), filter[role], filter[is_active],
     * filter[warehouse_id]. Ordinamenti: name (cognome e nome), email, created_at.
     */
    public function index(Request $request): UserCollection
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();
        $roleIds = array_map(fn (UserRole $role) => Role::idFor($role), UserPolicy::manageableRoles($actor));

        $users = QueryBuilder::for(User::query()->whereIn('role_id', $roleIds))
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = '%'.str_replace(['%', '_'], ['\%', '\_'], (string) $value).'%';
                    $query->where(fn (Builder $q) => $q
                        ->where('email', 'like', $term)
                        ->orWhereHas('profile', fn (Builder $p) => $p
                            ->where('first_name', 'like', $term)
                            ->orWhere('last_name', 'like', $term)));
                }),
                AllowedFilter::callback('role', function (Builder $query, mixed $value) {
                    $role = UserRole::tryFrom((string) $value);
                    $query->where('role_id', $role !== null ? Role::idFor($role) : 0);
                }),
                AllowedFilter::exact('is_active'),
                AllowedFilter::callback('warehouse_id', fn (Builder $query, mixed $value) => $query
                    ->whereHas('profile', fn (Builder $p) => $p->where('warehouse_id', (int) $value))),
            )
            ->allowedSorts(
                // Ordinamento per cognome e nome del profilo, con una sottoquery (niente join duplicate).
                AllowedSort::callback('name', fn (Builder $query, bool $descending) => $query
                    ->orderBy(UserProfile::query()->select('last_name')->whereColumn('user_profiles.user_id', 'users.id'), $descending ? 'desc' : 'asc')
                    ->orderBy(UserProfile::query()->select('first_name')->whereColumn('user_profiles.user_id', 'users.id'), $descending ? 'desc' : 'asc')),
                'email',
                'created_at',
            )
            ->defaultSort('email')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return new UserCollection($users);
    }

    /**
     * GET /api/v1/users/{user}
     */
    public function show(User $user, WarehouseDirectory $warehouses): UserResource
    {
        Gate::authorize('view', $user);

        return $this->resource($user, $warehouses);
    }

    /**
     * POST /api/v1/users
     *
     * Crea l'utente con una password temporanea, restituita una sola volta in
     * meta.temporary_password. Risposta 201.
     */
    public function store(UserRequest $request, CreateUser $create, WarehouseDirectory $warehouses): JsonResponse
    {
        Gate::authorize('create', User::class);

        [$user, $temporaryPassword] = $create->execute(UserData::fromValidated($request->validated()));

        return $this->resource($user, $warehouses)
            ->additional(['meta' => ['temporary_password' => $temporaryPassword]])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * PUT /api/v1/users/{user}
     */
    public function update(UserRequest $request, User $user, UpdateUser $update, WarehouseDirectory $warehouses): UserResource
    {
        Gate::authorize('update', $user);

        return $this->resource($update->execute($user, UserData::fromValidated($request->validated())), $warehouses);
    }

    /**
     * POST /api/v1/users/{user}/activate
     */
    public function activate(User $user, SetUserActive $setActive, WarehouseDirectory $warehouses): UserResource
    {
        Gate::authorize('update', $user);

        return $this->resource($setActive->execute($user, true), $warehouses);
    }

    /**
     * POST /api/v1/users/{user}/deactivate
     *
     * Disattiva l'utente e chiude tutte le sue sessioni.
     */
    public function deactivate(User $user, SetUserActive $setActive, WarehouseDirectory $warehouses): UserResource
    {
        Gate::authorize('update', $user);

        return $this->resource($setActive->execute($user, false), $warehouses);
    }

    /**
     * POST /api/v1/users/{user}/reset-password
     *
     * Nuova password temporanea, restituita una sola volta in meta.temporary_password.
     */
    public function resetPassword(User $user, ResetUserPassword $reset, WarehouseDirectory $warehouses): UserResource
    {
        Gate::authorize('update', $user);

        $temporaryPassword = $reset->execute($user);

        return $this->resource($user, $warehouses)->additional(['meta' => ['temporary_password' => $temporaryPassword]]);
    }

    /**
     * Risorsa dell'utente con il nome del magazzino.
     */
    private function resource(User $user, WarehouseDirectory $warehouses): UserResource
    {
        $warehouseId = $user->profile?->warehouse_id;
        $name = $warehouseId !== null ? ($warehouses->namesByIds([$warehouseId])[$warehouseId] ?? null) : null;

        return (new UserResource($user))->withWarehouseName($name);
    }
}
