<?php

// Respaldo de la base de datos con mysqldump (comando: php artisan bd:respaldar).
return [

    // Carpeta donde se guardan los archivos .sql.
    'carpeta' => env('RESPALDOS_CARPETA', storage_path('app/respaldos-bd')),

    // Ruta a mysqldump. En Laragon no suele estar en el PATH, por eso se configura.
    'mysqldump' => env('MYSQLDUMP_PATH', 'mysqldump'),

    // Cuántos respaldos conservar (los más recientes). 0 = conservar todos.
    'conservar' => (int) env('RESPALDOS_CONSERVAR', 8),

    // Segundos máximos que puede tardar mysqldump.
    'tiempo_limite' => (int) env('RESPALDOS_TIEMPO_LIMITE', 600),
];
