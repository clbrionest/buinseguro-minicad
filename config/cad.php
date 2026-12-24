<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Indicador de Estado de Conexión en Tiempo Real (WebSocket / Red)
    |--------------------------------------------------------------------------
    |
    | Controla si se muestra la insignia de estado de conexión en tiempo real
    | en la consola CAD. Permite ocultarla mediante .env si no se requiere.
    |
    */
    'show_connection_indicator' => (bool) env('CAD_SHOW_CONNECTION_INDICATOR', true),
];
