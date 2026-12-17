<?php

/*
|--------------------------------------------------------------------------
| Test architetturali
|--------------------------------------------------------------------------
|
| Regole verificate su tutto il codice dell'applicazione:
| - preset "php":      nessuna funzione di debug dimenticata (dd, dump, var_dump…)
|                      e nessuna funzione PHP deprecata;
| - preset "security": nessuna funzione insicura (eval, md5 per password, exec…).
|
| Le regole sui confini tra moduli (ADR 0002) verranno aggiunte con i moduli.
|
*/

arch()->preset()->php();

arch()->preset()->security();
