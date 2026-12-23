<?php

namespace App\Core\Http;

use App\Core\Exceptions\DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Throwable;

/**
 * Converte qualsiasi eccezione sollevata durante una richiesta alle API
 * nel formato di errore uniforme (ADR 0015):
 *
 *     { "error": { "code": "...", "message": "...", "details": { ... } } }
 *
 * - code:    stabile, usato dal front-end per decidere come reagire;
 * - message: tradotto in italiano (lang/it/errors.php), mostrabile all'utente;
 * - details: informazioni aggiuntive (es. errori di validazione per campo).
 *
 * Registrato in bootstrap/app.php. Il rendering non influisce sul logging:
 * le eccezioni impreviste continuano a essere registrate da Laravel.
 */
class ApiExceptionRenderer
{
    /**
     * Restituisce la risposta JSON per le richieste alle API, null per le altre
     * (in quel caso Laravel usa il proprio rendering standard).
     */
    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') && ! $request->expectsJson()) {
            return null;
        }

        // L'ordine conta: i casi più specifici vanno valutati prima di HttpExceptionInterface.
        return match (true) {
            $e instanceof ValidationException => $this->error(
                422, 'validation_failed', $e->errors(),
            ),
            $e instanceof AuthenticationException => $this->error(401, 'unauthenticated'),
            $e instanceof AuthorizationException,
            $e instanceof AccessDeniedHttpException => $this->error(403, 'forbidden'),
            $e instanceof ModelNotFoundException,
            $e instanceof NotFoundHttpException => $this->error(404, 'not_found'),
            $e instanceof TooManyRequestsHttpException => $this->error(
                429, 'too_many_requests', [], $e->getHeaders(),
            ),
            $e instanceof DomainException => $this->error(
                $e->status(), $e->errorCode(), $e->details(), [], $e->userMessage(),
            ),
            // Altre eccezioni HTTP, comprese quelle che Laravel ricava da altre eccezioni
            // (es. una Policy con denyAsNotFound diventa un 404).
            $e instanceof HttpExceptionInterface => $this->error(
                $e->getStatusCode(), $this->codeForStatus($e->getStatusCode()), [], $e->getHeaders(),
            ),
            default => $this->error(500, 'server_error', $this->debugDetails($e)),
        };
    }

    /**
     * Costruisce la risposta di errore.
     *
     * @param  int  $status  stato HTTP
     * @param  string  $code  codice stabile dell'errore
     * @param  array<string, mixed>  $details  dettagli aggiuntivi
     * @param  array<string, string>  $headers  header da propagare (es. Retry-After)
     * @param  string|null  $message  messaggio già tradotto; se null si usa errors.<code>
     */
    private function error(
        int $status,
        string $code,
        array $details = [],
        array $headers = [],
        ?string $message = null,
    ): JsonResponse {
        return new JsonResponse([
            'error' => [
                'code' => $code,
                'message' => $message ?? __('errors.'.$code),
                // Oggetto vuoto e non array vuoto, per un tipo JSON coerente lato front-end.
                'details' => (object) $details,
            ],
        ], $status, $headers);
    }

    /**
     * Codice di errore per uno stato HTTP generico.
     */
    private function codeForStatus(int $status): string
    {
        return match ($status) {
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            429 => 'too_many_requests',
            default => 'http_error',
        };
    }

    /**
     * Dettagli tecnici dell'errore imprevisto, inclusi solo con APP_DEBUG attivo:
     * in produzione non si espongono messaggi interni (OWASP: information disclosure).
     *
     * @return array<string, mixed>
     */
    private function debugDetails(Throwable $e): array
    {
        if (! config('app.debug')) {
            return [];
        }

        return [
            'exception' => $e::class,
            'message' => $e->getMessage(),
            'file' => $e->getFile().':'.$e->getLine(),
        ];
    }
}
