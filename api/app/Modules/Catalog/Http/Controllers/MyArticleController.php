<?php

namespace App\Modules\Catalog\Http\Controllers;

use App\Modules\Catalog\Http\Resources\ArticleAssignmentCollection;
use App\Modules\Catalog\Models\ArticleAssignment;
use Illuminate\Http\Request;

/**
 * Articoli assegnati all'agent autenticato, con la giacenza massima
 * (permesso view-own-articles sulle rotte: solo agent).
 *
 * L'elenco è sempre ristretto all'agent che chiede: un filtro agent_id diverso
 * nella richiesta non può allargarlo (le condizioni si sommano).
 */
class MyArticleController
{
    /**
     * GET /api/v1/me/articles
     *
     * Stessi filtri e ordinamenti di /article-assignments (search, sort, paginazione).
     */
    public function index(Request $request): ArticleAssignmentCollection
    {
        $base = ArticleAssignment::query()->where('agent_id', $request->user()?->getAuthIdentifier());

        return new ArticleAssignmentCollection(ArticleAssignmentController::listQuery($base, $request));
    }
}
