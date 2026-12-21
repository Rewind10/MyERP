<?php

/*
|--------------------------------------------------------------------------
| Testi del modulo Catalog
|--------------------------------------------------------------------------
*/

return [
    'sku_format' => 'Il codice può contenere solo lettere maiuscole, numeri e trattini.',
    'unit_code_format' => 'La sigla può contenere solo lettere maiuscole e numeri.',
    'barcode_invalid' => 'Il codice a barre non è un EAN-13 valido (13 cifre con cifra di controllo corretta).',
    'not_active' => 'Il valore scelto per :attribute non esiste o è disattivato.',
    'unit_decimals_locked' => 'I decimali non si possono cambiare: l\'unità è già usata da almeno un articolo.',
    'article_unit_locked' => 'L\'unità di misura non si può cambiare: l\'articolo è assegnato ad almeno un agent.',
    'article_not_active' => 'L\'articolo selezionato non esiste o è disattivato.',
    'agent_not_active' => 'L\'utente selezionato non è un agent attivo.',
    'already_assigned' => 'L\'articolo è già assegnato a questo agent.',
    'quantity_integer' => 'La quantità deve essere un numero intero per questa unità di misura.',
    'quantity_decimals' => 'La quantità ammette al massimo :decimals decimali per questa unità di misura.',

    'attributes' => [
        'sku' => 'codice',
        'code' => 'sigla',
        'name' => 'nome',
        'description' => 'descrizione',
        'decimals' => 'decimali',
        'category' => 'categoria',
        'unit' => 'unità di misura',
        'barcode' => 'codice a barre',
        'article' => 'articolo',
        'agent' => 'agent',
        'max_stock' => 'giacenza massima',
    ],
];
