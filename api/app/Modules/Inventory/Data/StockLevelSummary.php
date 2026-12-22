<?php

namespace App\Modules\Inventory\Data;

/**
 * Giacenza di un articolo in un'ubicazione, esposta agli altri moduli (contratto
 * StockDirectory). Le quantità sono stringhe con tre decimali, come nelle colonne.
 */
final readonly class StockLevelSummary
{
    /**
     * @param  string  $onHand  giacenza
     * @param  string  $reserved  impegnato dagli ordini in corso
     * @param  string  $available  disponibile (giacenza − impegnato)
     */
    public function __construct(
        public string $onHand,
        public string $reserved,
        public string $available,
    ) {}

    /**
     * Giacenza a zero, per le ubicazioni senza ancora una riga di stock.
     */
    public static function empty(): self
    {
        return new self('0.000', '0.000', '0.000');
    }

    /**
     * Rappresentazione per le risposte delle API.
     *
     * @return array{on_hand: string, reserved: string, available: string}
     */
    public function toArray(): array
    {
        return ['on_hand' => $this->onHand, 'reserved' => $this->reserved, 'available' => $this->available];
    }
}
