<?php

/*
|--------------------------------------------------------------------------
| Testi del modulo Customers
|--------------------------------------------------------------------------
*/

return [
    'vat_invalid' => 'La partita IVA non è valida (11 cifre con cifra di controllo corretta).',
    'vat_duplicate' => 'Esiste già un cliente con questa partita IVA: richiedere l\'associazione alla sede.',
    'postal_code_format' => 'Il CAP deve essere composto da 5 cifre.',
    'phone_format' => 'Il telefono può contenere solo numeri, spazi e i caratteri + ( ) . / -',
    'agent_not_active' => 'L\'utente selezionato non è un agent attivo.',
    'already_associated' => 'L\'agent è già associato a questo cliente.',

    'attributes' => [
        'business_name' => 'ragione sociale',
        'vat_number' => 'partita IVA',
        'address' => 'indirizzo',
        'postal_code' => 'CAP',
        'city' => 'città',
        'province' => 'provincia',
        'email' => 'email',
        'phone' => 'telefono',
        'notes' => 'note',
        'agent' => 'agent',
    ],
];
