<?php

namespace App\Modules\Catalog\Database\Factories;

use App\Modules\Catalog\Models\Article;
use App\Modules\Catalog\Models\ArticleAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory delle assegnazioni per i test. L'agent va indicato da chi la usa
 * (agent_id), perché gli utenti appartengono al modulo Identity.
 *
 * @extends Factory<ArticleAssignment>
 */
class ArticleAssignmentFactory extends Factory
{
    /**
     * @var class-string<ArticleAssignment>
     */
    protected $model = ArticleAssignment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'article_id' => Article::factory(),
            'max_stock' => fake()->numberBetween(10, 200),
        ];
    }
}
