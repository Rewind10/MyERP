<?php

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Exceptions\PasswordChangeRequiredException;
use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocca le API per chi ha una password temporanea, finché non la cambia.
 *
 * Restano accessibili solo le rotte necessarie al cambio: utente corrente, cambio
 * password, rinnovo della sessione e logout. Il controllo è lato server: non basta
 * che il front-end mostri la pagina di cambio password.
 *
 * Registrato nel gruppo di middleware "api" (bootstrap/app.php). L'utente viene letto
 * con la guardia "sanctum" perché il middleware di autenticazione della rotta non è
 * ancora stato eseguito.
 */
class EnsurePasswordChanged
{
    /**
     * Rotte consentite con una password temporanea.
     *
     * @var list<string>
     */
    private const ALLOWED_ROUTES = ['auth.me', 'auth.password', 'auth.refresh', 'auth.logout', 'auth.login'];

    /**
     * @param  Closure(Request): Response  $next
     *
     * @throws PasswordChangeRequiredException
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('sanctum');

        if ($user instanceof User && $user->must_change_password && ! $request->routeIs(...self::ALLOWED_ROUTES)) {
            throw new PasswordChangeRequiredException;
        }

        return $next($request);
    }
}
