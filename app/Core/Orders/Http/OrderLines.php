<?php

namespace App\Core\Orders\Http;

use App\Core\Orders\Models\OrderDocument;
use App\Core\Orders\Models\OrderLine;
use App\Core\Orders\OrderDrafts;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Modifiche alle righe della bozza, comuni a tutti i tipi di ordine: aggiunta, modifica
 * della quantità e rimozione, solo da parte dell'agent che ha creato la bozza
 * (OrderDrafts::assertEditable). La validazione dei dati la fa la Form Request del modulo.
 */
final class OrderLines
{
    /**
     * Aggiunge una riga.
     */
    public static function add(OrderDocument $order, ?Authenticatable $user, int $articleId, mixed $quantity): void
    {
        OrderDrafts::assertEditable($order, $user);
        $order->lines()->create(['article_id' => $articleId, 'quantity' => $quantity]);
        $order->touch();
    }

    /**
     * Cambia la quantità di una riga.
     */
    public static function update(OrderDocument $order, OrderLine $line, ?Authenticatable $user, mixed $quantity): void
    {
        OrderDrafts::assertEditable($order, $user);
        $line->update(['quantity' => $quantity]);
        $order->touch();
    }

    /**
     * Rimuove una riga.
     */
    public static function remove(OrderDocument $order, OrderLine $line, ?Authenticatable $user): void
    {
        OrderDrafts::assertEditable($order, $user);
        $line->delete();
        $order->touch();
    }
}
