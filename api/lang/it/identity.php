<?php

/*
|--------------------------------------------------------------------------
| Testi del modulo Identity
|--------------------------------------------------------------------------
*/

return [
    'warehouse_not_active' => 'Il magazzino selezionato non esiste o non è attivo.',

    'attributes' => [
        'first_name' => 'nome',
        'last_name' => 'cognome',
        'role' => 'ruolo',
        'warehouse' => 'magazzino',
    ],

    'mail' => [
        'account_created' => [
            'subject' => 'Il tuo account MyERP è pronto',
            'greeting' => 'Benvenuto in MyERP',
            'line_created' => 'Un amministratore ha creato il tuo account.',
            'line_password' => 'Riceverai da lui la password temporanea: al primo accesso ti verrà chiesto di sceglierne una nuova.',
            'action' => 'Vai a MyERP',
        ],
    ],
];
