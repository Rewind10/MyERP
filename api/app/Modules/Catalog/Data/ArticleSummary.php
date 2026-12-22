<?php

namespace App\Modules\Catalog\Data;

/**
 * Dati essenziali di un articolo esposti agli altri moduli (contratto ArticleDirectory):
 * quanto serve per mostrarlo in un elenco e validarne le quantità, senza dipendere dai
 * modelli di Catalog.
 */
final readonly class ArticleSummary
{
    /**
     * @param  int  $id  id dell'articolo
     * @param  string  $sku  codice
     * @param  string  $name  nome
     * @param  bool  $isActive  articolo attivo
     * @param  string  $unitCode  sigla dell'unità di misura
     * @param  int  $decimals  decimali ammessi dall'unità di misura
     */
    public function __construct(
        public int $id,
        public string $sku,
        public string $name,
        public bool $isActive,
        public string $unitCode,
        public int $decimals,
    ) {}

    /**
     * Rappresentazione per le risposte delle API (stessa forma usata dal modulo Catalog).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'sku' => $this->sku,
            'name' => $this->name,
            'is_active' => $this->isActive,
            'unit' => ['code' => $this->unitCode, 'decimals' => $this->decimals],
        ];
    }
}
