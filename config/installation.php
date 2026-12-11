<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Instalador web
    |--------------------------------------------------------------------------
    |
    | Rutas y archivos que usa el asistente de instalación (/instalar). Las
    | rutas son configurables para poder probarlo sin tocar el .env real.
    |
    */

    'env_path' => env('INSTALL_ENV_PATH', base_path('.env')),

    'lock_path' => env('INSTALL_LOCK_PATH', storage_path('app/installed.lock')),

    'create_storage_link' => true,

    'seed_qualities' => true,

];
