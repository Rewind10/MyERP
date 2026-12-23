<?php

namespace App\Modules\Catalog;

use App\Core\Providers\ModuleServiceProvider;
use App\Modules\Catalog\Contracts\ArticleDirectory;
use App\Modules\Catalog\Services\EloquentArticleDirectory;

/**
 * Service provider del modulo Catalog: categorie, unità di misura, articoli
 * e assegnazione degli articoli agli agent con la giacenza massima.
 *
 * Rotte e migrazioni sono caricate dal provider base (ModuleServiceProvider).
 * I permessi (manage-catalog, view-own-articles) sono definiti nel modulo Identity,
 * che conosce i ruoli.
 */
class CatalogServiceProvider extends ModuleServiceProvider
{
    /**
     * Contratti pubblici del modulo.
     */
    public function register(): void
    {
        $this->app->bind(ArticleDirectory::class, EloquentArticleDirectory::class);
    }
}
