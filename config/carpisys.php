<?php

return [
    /*
    | Nombre de la carpintería que se crea al actualizar una instalación que ya tenía datos
    | (todos esos datos quedan a su nombre) o al instalar en un taller sin carpinterías.
    */
    'nombre_taller' => env('CARPISYS_TALLER', 'Mi carpintería'),

    /*
    | Registro público de carpinterías en /registro. Apagado por defecto: en el servidor de
    | un solo taller no tiene sentido y en internet invita a cuentas basura. Actívalo solo
    | en un servidor que deba aceptar carpinterías nuevas (CARPISYS_REGISTRO_ABIERTO=true).
    */
    'registro_abierto' => (bool) env('CARPISYS_REGISTRO_ABIERTO', false),
];
