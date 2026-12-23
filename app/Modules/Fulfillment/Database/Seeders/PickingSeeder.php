<?php

namespace App\Modules\Fulfillment\Database\Seeders;

use App\Core\Orders\OrderDrafts;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Customers\Contracts\CustomerDirectory;
use App\Modules\Fulfillment\Actions\AdvancePickingOrder;
use App\Modules\Fulfillment\Actions\RejectPickingOrder;
use App\Modules\Fulfillment\Actions\ShipPickingOrder;
use App\Modules\Fulfillment\Actions\SubmitPickingOrder;
use App\Modules\Fulfillment\Enums\PickingStatus;
use App\Modules\Fulfillment\Models\PickingOrder;
use App\Modules\Fulfillment\Services\PickingLimits;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Ordini di prelievo di esempio, uno per stato, creati con le stesse Actions usate dalle
 * API: numerazione, storico e movimenti di magazzino restano coerenti.
 *
 * Gli agent attivi con un hub e almeno un cliente ricevono a turno un ordine inviato, in
 * preparazione, preparato, spedito, in bozza o rifiutato, per un loro cliente, con da una a
 * tre righe entro il disponibile della loro giacenza.
 * Va eseguito dopo ReplenishmentSeeder; non fa nulla se esistono già ordini di prelievo.
 */
class PickingSeeder extends Seeder
{
    /** Stato finale degli ordini di esempio, assegnato agli agent a turno. */
    private const STAGES = [
        PickingStatus::Submitted,
        PickingStatus::InPreparation,
        PickingStatus::Prepared,
        PickingStatus::Shipped,
        PickingStatus::Draft,
        PickingStatus::Rejected,
    ];

    /**
     * Esegue il seeder.
     */
    public function run(UserDirectory $users, ArticleDirectory $articles, CustomerDirectory $customers, PickingLimits $limits): void
    {
        if (PickingOrder::query()->exists()) {
            return;
        }

        $articleIds = $articles->activeIds();
        $stage = 0;

        foreach ($users->agentsByIds($users->activeAgentIds()) as $agent) {
            $customerIds = $customers->activeIdsOf($agent->id);
            $available = array_filter(
                $limits->availableFor($agent->id, $articleIds),
                fn (string $quantity) => Quantity::toThousandths($quantity) > 0,
            );
            if ($agent->warehouseId === null || $customerIds === [] || $available === []) {
                continue;
            }

            $customerId = Arr::random($customerIds);
            $customer = $customers->summariesByIds([$customerId])[$customerId];
            $order = app(OrderDrafts::class)->create(PickingOrder::class, $agent->id, PickingOrder::customerAttributes($customer));

            /** @var list<int> $candidates */
            $candidates = Arr::random(array_keys($available), min(3, count($available)));
            $summaries = $articles->summariesByIds($candidates);
            foreach ($candidates as $articleId) {
                $quantity = $this->quantity(Quantity::toThousandths($available[$articleId]), $summaries[$articleId]->decimals ?? 0);
                if ($quantity > 0) {
                    $order->lines()->create(['article_id' => $articleId, 'quantity' => Quantity::fromThousandths($quantity)]);
                }
            }

            if ($order->lines()->doesntExist()) {
                $order->delete();

                continue;
            }

            $this->advance($order, self::STAGES[$stage++ % count(self::STAGES)]);
        }
    }

    /**
     * Porta la bozza fino allo stato indicato, passando per gli stati intermedi.
     */
    private function advance(PickingOrder $order, PickingStatus $stage): void
    {
        if ($stage === PickingStatus::Draft) {
            return;
        }
        $order = app(SubmitPickingOrder::class)->execute($order, $order->agent_id);

        if ($stage === PickingStatus::Rejected) {
            app(RejectPickingOrder::class)->execute($order, null, null);

            return;
        }
        foreach ([PickingStatus::InPreparation, PickingStatus::Prepared] as $step) {
            if ($stage === PickingStatus::Submitted) {
                return;
            }
            $order = app(AdvancePickingOrder::class)->execute($order, $step, null);
            if ($stage === $step) {
                return;
            }
        }
        app(ShipPickingOrder::class)->execute($order, null);
    }

    /**
     * Quantità di esempio in millesimi: fino a metà del disponibile, in unità minime
     * dell'unità di misura (1 pezzo, 0,1 kg…), almeno un'unità minima se possibile.
     */
    private function quantity(int $available, int $decimals): int
    {
        $step = 10 ** (Quantity::SCALE - min($decimals, Quantity::SCALE));
        $half = intdiv(intdiv($available, 2), $step) * $step;

        return $half >= $step ? $half : (intdiv($available, $step) * $step);
    }
}
