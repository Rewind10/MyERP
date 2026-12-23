<?php

namespace App\Core\Console;

use Illuminate\Console\Command;

/**
 * Ripristino della demo: ricrea il database e i dati di esempio.
 *
 * Pensato per il cron notturno dell'installazione dimostrativa, così i visitatori trovano
 * sempre la demo nello stato iniziale. Funziona solo con la modalità demo attiva
 * (DEMO_MODE=true): su qualsiasi altra installazione si rifiuta, per non cancellare dati reali.
 *
 * Passi: migrate:fresh con i seeder (in produzione serve --force) e svuotamento della cache,
 * che contiene le impostazioni di sistema e i contatori dei tentativi di accesso.
 * Tutte le sessioni aperte terminano, perché anche i token vengono ricreati.
 *
 * Uso: php artisan myerp:demo-reset
 */
class DemoResetCommand extends Command
{
    protected $signature = 'myerp:demo-reset';

    protected $description = 'Ricrea database e dati di esempio della demo (solo con DEMO_MODE=true)';

    public function handle(): int
    {
        if (! config('myerp.demo.enabled')) {
            $this->error('Modalità demo non attiva (DEMO_MODE): nessuna modifica eseguita.');

            return self::FAILURE;
        }

        $this->info('Ripristino della demo in corso…');

        $migrated = $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
        if ($migrated !== self::SUCCESS) {
            $this->error('Ripristino non riuscito durante le migrazioni.');

            return self::FAILURE;
        }

        $this->call('cache:clear');
        $this->info('Demo ripristinata.');

        return self::SUCCESS;
    }
}
