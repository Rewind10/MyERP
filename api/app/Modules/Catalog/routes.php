<?php

use App\Modules\Catalog\Http\Controllers\ArticleAssignmentController;
use App\Modules\Catalog\Http\Controllers\ArticleController;
use App\Modules\Catalog\Http\Controllers\CategoryController;
use App\Modules\Catalog\Http\Controllers\MyArticleController;
use App\Modules\Catalog\Http\Controllers\UnitController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotte del modulo Catalog
|--------------------------------------------------------------------------
|
| Caricate da CatalogServiceProvider con il prefisso /api/v1.
| I permessi manage-catalog (admin) e view-own-articles (agent) sono definiti
| nel modulo Identity. Catalogo completo degli endpoint: docs/api/endpoints.md
|
*/

Route::middleware(['auth:sanctum', 'can:manage-catalog'])->group(function () {
    Route::prefix('categories')->name('categories.')->group(function () {
        Route::get('/', [CategoryController::class, 'index'])->name('index');
        Route::post('/', [CategoryController::class, 'store'])->name('store');
        Route::put('/{category}', [CategoryController::class, 'update'])->name('update');
        Route::post('/{category}/activate', [CategoryController::class, 'activate'])->name('activate');
        Route::post('/{category}/deactivate', [CategoryController::class, 'deactivate'])->name('deactivate');
    });

    Route::prefix('units')->name('units.')->group(function () {
        Route::get('/', [UnitController::class, 'index'])->name('index');
        Route::post('/', [UnitController::class, 'store'])->name('store');
        Route::put('/{unit}', [UnitController::class, 'update'])->name('update');
        Route::post('/{unit}/activate', [UnitController::class, 'activate'])->name('activate');
        Route::post('/{unit}/deactivate', [UnitController::class, 'deactivate'])->name('deactivate');
    });

    Route::prefix('articles')->name('articles.')->group(function () {
        Route::get('/', [ArticleController::class, 'index'])->name('index');
        Route::post('/', [ArticleController::class, 'store'])->name('store');
        Route::get('/{article}', [ArticleController::class, 'show'])->name('show');
        Route::put('/{article}', [ArticleController::class, 'update'])->name('update');
        Route::post('/{article}/activate', [ArticleController::class, 'activate'])->name('activate');
        Route::post('/{article}/deactivate', [ArticleController::class, 'deactivate'])->name('deactivate');
    });

    Route::prefix('article-assignments')->name('article-assignments.')->group(function () {
        Route::get('/', [ArticleAssignmentController::class, 'index'])->name('index');
        Route::post('/', [ArticleAssignmentController::class, 'store'])->name('store');
        Route::put('/{assignment}', [ArticleAssignmentController::class, 'update'])->name('update');
        Route::delete('/{assignment}', [ArticleAssignmentController::class, 'destroy'])->name('destroy');
    });
});

// Articoli assegnati all'agent autenticato.
Route::middleware(['auth:sanctum', 'can:view-own-articles'])
    ->get('/me/articles', [MyArticleController::class, 'index'])
    ->name('me.articles');
