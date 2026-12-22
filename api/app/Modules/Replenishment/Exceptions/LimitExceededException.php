<?php

namespace App\Modules\Replenishment\Exceptions;

use App\Core\Exceptions\DomainException;
use App\Modules\Replenishment\Data\LineLimit;

/**
 * Una o più righe superano la quantità ordinabile (doppio limite): giacenza massima
 * dell'agent o disponibile della sede. I dettagli elencano le righe da correggere.
 */
class LimitExceededException extends DomainException
{
    /**
     * @param  array<int, array{requested: string, limit: LineLimit}>  $violations  righe per id dell'articolo
     */
    public function __construct(private readonly array $violations)
    {
        parent::__construct();
    }

    public function errorCode(): string
    {
        return 'replenishment_limit_exceeded';
    }

    /**
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $lines = [];
        foreach ($this->violations as $articleId => $violation) {
            $lines[] = ['article_id' => $articleId, 'requested' => $violation['requested'], ...$violation['limit']->toArray()];
        }

        return ['lines' => $lines];
    }
}
