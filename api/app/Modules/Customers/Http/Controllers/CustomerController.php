<?php

namespace App\Modules\Customers\Http\Controllers;

use App\Core\Database\Like;
use App\Core\Http\PerPage;
use App\Modules\Customers\Http\Requests\CustomerAgentRequest;
use App\Modules\Customers\Http\Requests\CustomerRequest;
use App\Modules\Customers\Http\Resources\CustomerResource;
use App\Modules\Customers\Models\Customer;
use App\Modules\Customers\Models\CustomerAgent;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Inventory\Contracts\WarehouseDirectory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

/**
 * Anagrafica dei customer.
 *
 * Visibilità: l'admin (permesso manage-customers) vede tutti i customer; l'agent solo
 * quelli a cui è associato. Un customer non visibile risponde 404, così l'agent non
 * scopre nemmeno che esiste.
 *
 * - Creazione: solo l'agent (permesso create-customers), che ne diventa subito l'agent associato.
 * - Modifica: l'admin o un agent associato.
 * - Attivazione, disattivazione e associazione degli agent: solo l'admin.
 *   Un customer può restare senza agent: lo riassegna l'admin.
 */
class CustomerController
{
    /**
     * GET /api/v1/customers
     *
     * Filtri: filter[search] (ragione sociale, partita IVA, città), filter[is_active],
     * filter[agent_id]. Ordinamenti: business_name, city, agents_count, created_at.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $customers = QueryBuilder::for($this->visible($request)->withCount('agentLinks as agents_count'))
            ->allowedFilters(
                AllowedFilter::callback('search', function (Builder $query, mixed $value) {
                    $term = Like::contains($value);
                    $query->where(fn (Builder $q) => $q
                        ->where('business_name', 'like', $term)
                        ->orWhere('vat_number', 'like', $term)
                        ->orWhere('city', 'like', $term));
                }),
                AllowedFilter::exact('is_active'),
                // Stessa condizione dello scope Customer::ofAgent(): qui la query arriva
                // dalla libreria senza il tipo del modello, quindi si usa la sottoquery.
                AllowedFilter::callback('agent_id', fn (Builder $query, mixed $value) => $query
                    ->whereIn('id', CustomerAgent::customerIdsOf((int) $value))),
            )
            ->allowedSorts('business_name', 'city', 'agents_count', 'created_at')
            ->defaultSort('business_name')
            ->paginate(PerPage::from($request))
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    /**
     * GET /api/v1/customers/{customer}
     */
    public function show(Request $request, int $customer): CustomerResource
    {
        return $this->resource($this->find($request, $customer));
    }

    /**
     * POST /api/v1/customers
     *
     * L'agent che crea il customer ne diventa l'agent associato, nella stessa transazione.
     */
    public function store(CustomerRequest $request): JsonResponse
    {
        $agentId = (int) $request->user()?->getAuthIdentifier();

        $customer = DB::transaction(function () use ($request, $agentId) {
            $customer = Customer::query()->create([...$request->validated(), 'is_active' => true, 'created_by' => $agentId]);
            CustomerAgent::query()->create(['customer_id' => $customer->id, 'agent_id' => $agentId, 'assigned_by' => $agentId]);

            return $customer;
        });

        return $this->resource($customer)->response()->setStatusCode(201);
    }

    /**
     * PUT /api/v1/customers/{customer}
     */
    public function update(CustomerRequest $request, int $customer): CustomerResource
    {
        $model = $this->find($request, $customer);
        $model->update($request->validated());

        return $this->resource($model);
    }

    /**
     * POST /api/v1/customers/{customer}/activate
     */
    public function activate(Request $request, int $customer): CustomerResource
    {
        $model = $this->find($request, $customer);
        $model->update(['is_active' => true]);

        return $this->resource($model);
    }

    /**
     * POST /api/v1/customers/{customer}/deactivate
     */
    public function deactivate(Request $request, int $customer): CustomerResource
    {
        $model = $this->find($request, $customer);
        $model->update(['is_active' => false]);

        return $this->resource($model);
    }

    /**
     * POST /api/v1/customers/{customer}/agents: associa un agent (solo admin).
     */
    public function attachAgent(CustomerAgentRequest $request, int $customer): CustomerResource
    {
        $model = $this->find($request, $customer);
        CustomerAgent::query()->create([
            'customer_id' => $model->id,
            'agent_id' => (int) $request->validated('agent_id'),
            'assigned_by' => $request->user()?->getAuthIdentifier(),
        ]);

        return $this->resource($model);
    }

    /**
     * DELETE /api/v1/customers/{customer}/agents/{agent}: rimuove un'associazione (solo admin).
     * Il customer può restare senza agent.
     */
    public function detachAgent(Request $request, int $customer, int $agent): Response
    {
        $model = $this->find($request, $customer);
        $model->agentLinks()->where('agent_id', $agent)->delete();

        return response()->noContent();
    }

    /**
     * Customer visibili a chi chiede: tutti per l'admin, solo i propri per l'agent.
     *
     * @return Builder<Customer>
     */
    private function visible(Request $request): Builder
    {
        $query = Customer::query();

        return Gate::allows('manage-customers')
            ? $query
            : $query->ofAgent((int) $request->user()?->getAuthIdentifier());
    }

    /**
     * Customer visibile con l'id indicato; 404 se non esiste o non è visibile.
     */
    private function find(Request $request, int $id): Customer
    {
        return $this->visible($request)->withCount('agentLinks as agents_count')->findOrFail($id);
    }

    /**
     * Risorsa di un customer; per l'admin include gli agent associati, letti con una
     * chiamata per contratto (Identity per gli agent, Inventory per i magazzini).
     */
    private function resource(Customer $customer): CustomerResource
    {
        $resource = new CustomerResource($customer->loadCount('agentLinks as agents_count'));
        if (! Gate::allows('manage-customers')) {
            return $resource;
        }

        /** @var list<int> $agentIds */
        $agentIds = $customer->agentLinks()->orderBy('id')->pluck('agent_id')->all();
        $agents = app(UserDirectory::class)->agentsByIds($agentIds);
        $warehouseIds = array_values(array_filter(array_map(fn ($agent) => $agent->warehouseId, $agents)));
        $warehouseNames = app(WarehouseDirectory::class)->namesByIds($warehouseIds);

        $rows = [];
        foreach ($agentIds as $id) {
            if (isset($agents[$id])) {
                $rows[] = [
                    'agent' => $agents[$id],
                    'warehouse_name' => $agents[$id]->warehouseId !== null ? ($warehouseNames[$agents[$id]->warehouseId] ?? null) : null,
                ];
            }
        }

        return $resource->withAgents($rows);
    }
}
