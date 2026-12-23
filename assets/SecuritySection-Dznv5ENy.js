import{Kt as e,Vt as t,Xt as n,Yt as r,en as i,gn as a,un as o}from"./index-Qm3s8lFP.js";import{n as s,r as c,t as l}from"./AboutHero-DHU2yGes.js";import{n as u,t as d}from"./types-HkYzzfzi.js";import{t as f}from"./AboutSteps-DLbH18Cv.js";import{t as p}from"./AboutTable-D-4GXLRr.js";var m=[d(`app/Modules/Identity/Services/TokenService.php`,`about.code.rotation`,`
public function rotate(?string $plainToken, ?string $ip, ?string $userAgent): AuthTokens
{
    // La transazione restituisce null quando il token non è utilizzabile; l'eccezione viene
    // sollevata DOPO il commit, così la revoca della famiglia (riuso) resta salvata.
    $tokens = DB::transaction(function () use ($plainToken, $ip, $userAgent): ?AuthTokens {
        $current = RefreshToken::query()
            ->with('user')
            ->where('token_hash', $this->hash($plainToken))   // impronta SHA-256
            ->lockForUpdate()
            ->first();

        if ($current === null || $current->isExpired()) {
            return null;
        }

        // Riuso di un token già ruotato (possibile furto) oppure utente disattivato
        if ($current->isRevoked() || ! $current->user->is_active) {
            $this->revokeFamily($current->family_id);

            return null;
        }

        // nuova coppia di token; il refresh token usato viene revocato e collegato al nuovo
        return $this->issuePair($current->user, $current->family_id, $ip, $userAgent, $current);
    });

    return $tokens ?? throw new InvalidRefreshTokenException;
}`)],h=[d(`app/Modules/Identity/IdentityServiceProvider.php`,`about.code.gates`,`
Gate::define('view-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin)
    || $user->hasRole(UserRole::Agent)
    || $user->hasRole(UserRole::Operator));
Gate::define('create-replenishment', fn (User $user) => $user->hasRole(UserRole::Agent));
Gate::define('manage-replenishment', fn (User $user) => $user->hasRole(UserRole::Admin));
Gate::define('receive-replenishment', fn (User $user) => $user->hasRole(UserRole::Operator));`)],g=n({__name:`SecuritySection`,setup(n){let d=[`pi pi-sign-in`,`pi pi-send`,`pi pi-refresh`,`pi pi-replay`,`pi pi-sign-out`];return(n,g)=>(i(),e(t,null,[r(l,{section:`security`}),r(c,{section:`security`,block:`session`},{default:o(()=>[r(f,{source:`about.security.session.steps`,icons:d})]),_:1}),r(c,{section:`security`,block:`rotation`},{default:o(()=>[r(u,{snippets:a(m)},null,8,[`snippets`])]),_:1}),r(c,{section:`security`,block:`login`}),r(c,{section:`security`,block:`authorization`},{default:o(()=>[r(p,{source:`about.security.authorization`,columns:[`permission`,`roles`,`meaning`],"mono-first":``}),r(u,{snippets:a(h)},null,8,[`snippets`])]),_:1}),r(c,{section:`security`,block:`protection`}),r(s,{section:`security`})],64))}});export{g as default};