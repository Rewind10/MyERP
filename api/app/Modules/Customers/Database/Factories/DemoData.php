<?php

namespace App\Modules\Customers\Database\Factories;

use Illuminate\Support\Str;

/**
 * Dati di fantasia per i customer di esempio e dei test.
 *
 * La demo è pubblica: nessun dato deve poter corrispondere a una persona, un'azienda,
 * un dominio o una partita IVA reali.
 * - Ragioni sociali: nomi inventati che contengono "Demo".
 * - Email: dominio ".test", riservato (RFC 2606) e mai registrabile.
 * - Indirizzi: vie generiche con città reali (servono come indirizzo di spedizione).
 * - Partite IVA: cifra di controllo valida ma codice d'ufficio "000", che l'Agenzia
 *   delle Entrate non assegna: passano la verifica ma non appartengono a nessuno.
 */
final class DemoData
{
    /** Ragioni sociali inventate. */
    public const BUSINESS_NAMES = [
        'Alfa Demo Forniture S.r.l.', 'Beta Demo Distribuzione S.n.c.', 'Gamma Demo Ufficio S.r.l.',
        'Delta Demo Casa & Co. S.a.s.', 'Epsilon Demo Ricambi S.r.l.', 'Zeta Demo Market S.r.l.',
        'Eta Demo Servizi S.n.c.', 'Theta Demo Ingrosso S.p.A.', 'Iota Demo Commerciale S.r.l.',
        'Kappa Demo Bottega S.a.s.', 'Lambda Demo Logistica S.r.l.', 'Mi Demo Emporio S.n.c.',
        'Ni Demo Forniture Industriali S.r.l.', 'Xi Demo Cartoleria S.a.s.', 'Omicron Demo Elettronica S.r.l.',
        'Pi Demo Alimentari S.n.c.', 'Rho Demo Ferramenta S.r.l.', 'Sigma Demo Pulizie S.r.l.',
        'Tau Demo Uffici & Scuole S.a.s.', 'Ypsilon Demo Hotel Service S.r.l.', 'Phi Demo Ristorazione S.r.l.',
        'Chi Demo Edilizia S.n.c.', 'Psi Demo Tecnologia S.r.l.', 'Omega Demo Distribuzione S.p.A.',
        'Aurora Demo Negozi S.r.l.', 'Borealis Demo Forniture S.a.s.', 'Cometa Demo Market S.r.l.',
        'Dorado Demo Commercio S.n.c.', 'Eclisse Demo Casa S.r.l.', 'Fenice Demo Ingrosso S.r.l.',
    ];

    /** Vie generiche. */
    public const STREETS = [
        'Via dei Mille', 'Via Roma', 'Via Garibaldi', 'Corso Italia', 'Via Dante',
        'Via Verdi', 'Viale Europa', 'Via Manzoni', 'Via Mazzini', 'Piazza della Repubblica',
    ];

    /**
     * Città con provincia e CAP generale.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    public const CITIES = [
        ['Milano', 'MI', '20100'], ['Bergamo', 'BG', '24100'], ['Lecco', 'LC', '23900'],
        ['Como', 'CO', '22100'], ['Monza', 'MB', '20900'], ['Brescia', 'BS', '25100'],
        ['Varese', 'VA', '21100'], ['Sondrio', 'SO', '23100'],
    ];

    /** Dominio delle email di esempio: ".test" è riservato e non esiste. */
    public const EMAIL_DOMAIN = 'clienti-demo.test';

    /**
     * Prime 10 cifre di una partita IVA di fantasia: matricola progressiva e
     * codice d'ufficio "000", mai assegnato.
     */
    public static function vatDigits(int $progressive): string
    {
        return sprintf('%07d000', $progressive);
    }

    /**
     * Email di fantasia ricavata dalla ragione sociale, sul dominio riservato:
     * "Alfa Demo Forniture S.r.l." → alfa-demo-forniture@clienti-demo.test.
     */
    public static function email(string $businessName): string
    {
        return Str::slug(Str::before($businessName, ' S.')).'@'.self::EMAIL_DOMAIN;
    }
}
