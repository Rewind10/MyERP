<?php

namespace App\Modules\Replenishment\Data;

/**
 * Quanto un agent può ancora ordinare di un articolo (doppio limite):
 *
 *     ordinabile = min(massimo − giacenza − in arrivo, disponibile della sede), mai sotto zero
 *
 * "In arrivo" somma gli ordini inviati, accettati e spediti (in transito). Un articolo non
 * assegnato all'agent o disattivato non è ordinabile. Quantità come stringhe con tre decimali.
 */
final readonly class LineLimit
{
    /**
     * @param  bool  $orderable  articolo assegnato all'agent e attivo
     * @param  string|null  $maxStock  giacenza massima assegnata (null se non assegnato)
     * @param  string  $onHand  giacenza dell'agent nel suo hub
     * @param  string  $incoming  quantità in arrivo (ordini in corso e in transito)
     * @param  string  $headquartersAvailable  disponibile della sede
     * @param  string  $maxOrderable  quantità ancora ordinabile
     */
    public function __construct(
        public bool $orderable,
        public ?string $maxStock,
        public string $onHand,
        public string $incoming,
        public string $headquartersAvailable,
        public string $maxOrderable,
    ) {}

    /**
     * Rappresentazione per le risposte delle API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'orderable' => $this->orderable,
            'max_stock' => $this->maxStock,
            'on_hand' => $this->onHand,
            'incoming' => $this->incoming,
            'headquarters_available' => $this->headquartersAvailable,
            'max_orderable' => $this->maxOrderable,
        ];
    }
}
