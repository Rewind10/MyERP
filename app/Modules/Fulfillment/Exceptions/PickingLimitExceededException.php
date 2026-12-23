<?php

namespace App\Modules\Fulfillment\Exceptions;

use App\Core\Exceptions\DomainException;

/**
 * Una o più righe superano il disponibile dell'agent nel suo hub. I dettagli elencano le
 * righe da correggere con la quantità richiesta e il disponibile.
 */
class PickingLimitExceededException extends DomainException
{
    /**
     * @param  array<int, array{requested: string, available: string}>  $violations  righe per id dell'articolo
     */
    public function __construct(private readonly array $violations)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'picking_limit_exceeded';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $lines = [];
        foreach ($this->violations as $articleId => $violation) {
            $lines[] = ['article_id' => $articleId, ...$violation];
        }

        return ['lines' => $lines];
    }
}
