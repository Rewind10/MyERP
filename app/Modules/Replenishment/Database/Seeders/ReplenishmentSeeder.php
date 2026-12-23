<?php

namespace App\Modules\Replenishment\Database\Seeders;

use App\Core\Orders\OrderDrafts;
use App\Core\Support\Quantity;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Identity\Contracts\UserDirectory;
use App\Modules\Replenishment\Actions\AcceptOrder;
use App\Modules\Replenishment\Actions\ReceiveOrder;
use App\Modules\Replenishment\Actions\RejectOrder;
use App\Modules\Replenishment\Actions\ShipOrder;
use App\Modules\Replenishment\Actions\SubmitOrder;
use App\Modules\Replenishment\Enums\ReplenishmentStatus;
use App\Modules\Replenishment\Models\ReplenishmentOrder;
use App\Modules\Replenishment\Services\ReplenishmentLimits;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;

/**
 * Ordini di rifornimento di esempio, uno per stato, creati con le stesse Actions usate
 * dalle API: numerazione, storico e movimenti di magazzino restano coerenti.
 *
 * Gli agent attivi con un hub ricevono a turno un ordine in bozza, inviato, accettato,
 * spedito, ricevuto o rifiutato, con da una a tre righe entro la quantità ordinabile.
 * Va eseguito dopo StockSeeder; non fa nulla se esistono già ordini.
 */
class ReplenishmentSeeder extends Seeder
{
    /** Stato finale degli ordini di esempio, assegnato agli agent a turno. */
    private const STAGES = [
        ReplenishmentStatus::Submitted,
        ReplenishmentStatus::Accepted,
        ReplenishmentStatus::Shipped,
        ReplenishmentStatus::Draft,
        ReplenishmentStatus::Received,
        ReplenishmentStatus::Rejected,
    ];

    /**
     * Esegue il seeder.
     */
    public function run(UserDirectory $users, ArticleDirectory $articles, ReplenishmentLimits $limits): void
    {
        if (ReplenishmentOrder::query()->exists()) {
            return;
        }

        $agents = array_values(array_filter(
            $users->agentsByIds($users->activeAgentIds()),
            fn ($agent) => $agent->warehouseId !== null,
        ));

        foreach ($agents as $index => $agent) {
            $stage = self::STAGES[$index % count(self::STAGES)];
            $order = app(OrderDrafts::class)->create(ReplenishmentOrder::class, $agent->id, []);

            // Fino a tre articoli a caso tra quelli assegnati all'agent.
            $assigned = array_keys($articles->assignedTo($agent->id));
            /** @var list<int> $candidates */
            $candidates = Arr::random($assigned, min(3, count($assigned)));
            $summaries = $articles->summariesByIds($candidates);

            foreach ($limits->forAgent($agent->id, $candidates) as $articleId => $limit) {
                $quantity = $this->quantity(Quantity::toThousandths($limit->maxOrderable), $summaries[$articleId]->decimals ?? 0);
                if ($quantity > 0) {
                    $order->lines()->create(['article_id' => $articleId, 'quantity' => Quantity::fromThousandths($quantity)]);
                }
            }

            if ($order->lines()->doesntExist()) {
                $order->delete();

                continue;
            }

            $this->advance($order, $stage);
        }
    }

    /**
     * Porta la bozza fino allo stato indicato, passando per gli stati intermedi.
     */
    private function advance(ReplenishmentOrder $order, ReplenishmentStatus $stage): void
    {
        if ($stage === ReplenishmentStatus::Draft) {
            return;
        }
        $order = app(SubmitOrder::class)->execute($order, $order->agent_id);

        if ($stage === ReplenishmentStatus::Rejected) {
            app(RejectOrder::class)->execute($order, null, null);

            return;
        }
        if (in_array($stage, [ReplenishmentStatus::Accepted, ReplenishmentStatus::Shipped, ReplenishmentStatus::Received], true)) {
            $order = app(AcceptOrder::class)->execute($order, null);
        }
        if (in_array($stage, [ReplenishmentStatus::Shipped, ReplenishmentStatus::Received], true)) {
            $order = app(ShipOrder::class)->execute($order, null);
        }
        if ($stage === ReplenishmentStatus::Received) {
            app(ReceiveOrder::class)->execute($order, null);
        }
    }

    /**
     * Quantità di esempio in millesimi: da 1 a 5 unità minime dell'unità di misura
     * (1 pezzo, 0,1 kg…) moltiplicate per 10, senza superare l'ordinabile.
     */
    private function quantity(int $maxOrderable, int $decimals): int
    {
        $step = 10 ** (Quantity::SCALE - min($decimals, Quantity::SCALE));
        $wanted = random_int(1, 5) * 10 * $step;

        return intdiv(min($wanted, $maxOrderable), $step) * $step;
    }
}
