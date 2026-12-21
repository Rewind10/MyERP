<?php

namespace App\Modules\Catalog\Database\Seeders;

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Catalog\Support\Ean13;
use App\Modules\Identity\Contracts\UserDirectory;
use Illuminate\Database\Seeder;

/**
 * Catalogo di esempio per la demo: unità di misura, categorie e articoli di un
 * catalogo generico, più le assegnazioni agli agent attivi.
 *
 * La demo è pubblica: gli articoli hanno nomi generici, senza marchi registrati, e codici
 * a barre con prefisso 200, riservato da GS1 all'uso interno (nessun prodotto reale).
 *
 * Unità, categorie e articoli sono idempotenti (aggiornati per codice o nome);
 * le assegnazioni si creano solo se non ce n'è ancora nessuna.
 * Va eseguito dopo IdentitySeeder (servono gli agent).
 */
class CatalogSeeder extends Seeder
{
    /**
     * Unità di misura: sigla => [nome, decimali].
     *
     * @var array<string, array{0: string, 1: int}>
     */
    private const UNITS = [
        'PZ' => ['Pezzo', 0],
        'CF' => ['Confezione', 0],
        'KG' => ['Chilogrammo', 3],
        'LT' => ['Litro', 3],
        'MT' => ['Metro', 2],
    ];

    /**
     * Categorie con il prefisso dei codici articolo e gli articoli: [nome, sigla dell'unità].
     *
     * @var array<string, array{prefix: string, description: string, articles: list<array{0: string, 1: string}>}>
     */
    private const CATALOG = [
        'Cancelleria' => [
            'prefix' => 'CAN',
            'description' => 'Carta, scrittura e archiviazione per l\'ufficio.',
            'articles' => [
                ['Risma carta A4 80 g', 'CF'], ['Penna a sfera blu', 'PZ'], ['Evidenziatore giallo', 'PZ'],
                ['Quaderno a righe A5', 'PZ'], ['Raccoglitore ad anelli', 'PZ'], ['Foglietti adesivi 76x76 mm', 'CF'],
                ['Cucitrice da scrivania', 'PZ'], ['Punti metallici 6/4', 'CF'],
            ],
        ],
        'Elettronica' => [
            'prefix' => 'ELE',
            'description' => 'Accessori e piccoli dispositivi elettronici.',
            'articles' => [
                ['Cavo dati e ricarica 1 m', 'PZ'], ['Caricatore da parete 20 W', 'PZ'], ['Mouse wireless', 'PZ'],
                ['Tastiera USB', 'PZ'], ['Pile alcaline AA', 'CF'], ['Chiavetta di memoria 64 GB', 'PZ'],
                ['Cavo di rete', 'MT'], ['Ciabatta 6 prese', 'PZ'],
            ],
        ],
        'Casa' => [
            'prefix' => 'CAS',
            'description' => 'Pulizia e prodotti per la casa.',
            'articles' => [
                ['Detersivo piatti', 'LT'], ['Detergente multiuso', 'LT'], ['Sacchi spazzatura 50 l', 'CF'],
                ['Carta assorbente', 'CF'], ['Spugne abrasive', 'CF'], ['Guanti in lattice', 'CF'],
                ['Sapone liquido mani', 'LT'], ['Panni in microfibra', 'CF'],
            ],
        ],
        'Ferramenta' => [
            'prefix' => 'FER',
            'description' => 'Utensili, minuteria e materiali di consumo.',
            'articles' => [
                ['Viti per legno 4x40', 'CF'], ['Tasselli 8 mm', 'CF'], ['Nastro isolante', 'PZ'],
                ['Cacciavite a croce', 'PZ'], ['Metro avvolgibile 5 m', 'PZ'], ['Corda in nylon', 'MT'],
                ['Colla vinilica', 'KG'], ['Guanti da lavoro', 'PZ'],
            ],
        ],
        'Alimentari' => [
            'prefix' => 'ALI',
            'description' => 'Prodotti alimentari confezionati.',
            'articles' => [
                ['Caffè in grani', 'KG'], ['Zucchero semolato', 'KG'], ['Acqua naturale 0,5 l', 'CF'],
                ['Olio extravergine di oliva', 'LT'], ['Pasta di semola', 'KG'], ['Biscotti secchi', 'CF'],
                ['Tè nero in bustine', 'CF'], ['Succo di frutta', 'LT'],
            ],
        ],
    ];

    /**
     * Esegue il seeder.
     */
    public function run(UserDirectory $users): void
    {
        $units = $this->seedUnits();
        $this->seedArticles($units);
        $this->seedAssignments($users->activeAgentIds());
    }

    /**
     * @return array<string, Unit> unità per sigla
     */
    private function seedUnits(): array
    {
        $units = [];
        foreach (self::UNITS as $code => [$name, $decimals]) {
            $units[$code] = Unit::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'decimals' => $decimals, 'is_active' => true],
            );
        }

        return $units;
    }

    /**
     * Articoli con codici progressivi per categoria (es. CAN-0001) e codice a barre
     * EAN-13 valido con prefisso 200 (uso interno), costruito da un progressivo globale.
     *
     * @param  array<string, Unit>  $units
     */
    private function seedArticles(array $units): void
    {
        $progressive = 0;
        foreach (self::CATALOG as $categoryName => $data) {
            $category = Category::query()->updateOrCreate(
                ['name' => $categoryName],
                ['description' => $data['description'], 'is_active' => true],
            );

            foreach ($data['articles'] as $index => [$name, $unitCode]) {
                $progressive++;
                Article::query()->updateOrCreate(
                    ['sku' => sprintf('%s-%04d', $data['prefix'], $index + 1)],
                    [
                        'name' => $name,
                        'description' => null,
                        'category_id' => $category->id,
                        'unit_id' => $units[$unitCode]->id,
                        'barcode' => Ean13::fromDigits(sprintf('2001234%05d', $progressive)),
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    /**
     * Da 8 a 14 articoli a caso per ogni agent, con massimi plausibili per l'unità:
     * numeri tondi per pezzi e confezioni, decimali per peso, volume e lunghezza.
     *
     * @param  list<int>  $agentIds
     */
    private function seedAssignments(array $agentIds): void
    {
        if ($agentIds === [] || ArticleAssignment::query()->exists()) {
            return;
        }

        $articles = Article::query()->where('is_active', true)->get();

        foreach ($agentIds as $agentId) {
            foreach ($articles->random(min($articles->count(), random_int(8, 14))) as $article) {
                $maxStock = $article->unit->decimals > 0
                    ? random_int(100, 5000) / 10
                    : random_int(2, 30) * 10;

                ArticleAssignment::query()->create([
                    'article_id' => $article->id,
                    'agent_id' => $agentId,
                    'max_stock' => $maxStock,
                ]);
            }
        }
    }
}
