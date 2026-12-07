<?php
/**
 * Copia este archivo como config/credenciales.php y completa los datos.
 * credenciales.php NO se sube al repositorio (está en .gitignore).
 *
 * En InfinityFree los datos están en: Panel de control > MySQL Databases.
 */
return [
    // Host MySQL. En InfinityFree NO es localhost: tiene la forma sqlXXX.infinityfree.com
    'host'    => 'sql311.infinityfree.com',

    // Puerto. Normalmente 3306.
    'puerto'  => 3306,

    // Nombre de la base. En InfinityFree lleva el prefijo: if0_XXXXXXXX_crehana
    'base'    => 'if0_43116021_crehana',

    // Usuario MySQL. En InfinityFree: if0_XXXXXXXX
    'usuario' => 'if0_43116021',

    // Clave MySQL. En InfinityFree es la clave de la cuenta de hosting (vPanel).
    'clave'   => 'RGpNPqtD6d',
];
