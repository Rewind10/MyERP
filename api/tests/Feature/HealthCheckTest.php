<?php

/*
|--------------------------------------------------------------------------
| Controllo di salute
|--------------------------------------------------------------------------
|
| Verifica che l'applicazione si avvii correttamente e risponda sull'endpoint
| /up, usato anche per il monitoraggio dopo un rilascio.
|
*/

it('risponde sull\'endpoint di controllo di salute', function () {
    $this->get('/up')->assertOk();
});
