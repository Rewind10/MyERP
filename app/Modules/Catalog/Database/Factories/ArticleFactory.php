<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Unit;
use App\Modules\Catalog\Support\Ean13;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory degli articoli per test e dati di esempio.
 *
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    /**
     * @var class-string<Article>
     */
    protected $model = Article::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sku' => 'ART-'.fake()->unique()->numerify('#####'),
            'name' => ucfirst(fake()->words(3, true)),
            'description' => fake()->sentence(),
            'category_id' => Category::factory(),
            'unit_id' => Unit::factory(),
            // Prefisso 200: riservato da GS1 all'uso interno, mai assegnato a prodotti in commercio.
            'barcode' => Ean13::fromDigits('200'.fake()->unique()->numerify('#########')),
            'is_active' => true,
        ];
    }

    /** Articolo disattivato. */
    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
