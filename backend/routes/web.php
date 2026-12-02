<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'role:CADASTRADO,VENDEDOR,VISTORIADOR,ADMINISTRADOR'])->get('/', function () {
    return response()->json([
        'name' => 'EntreLares API',
        'status' => 'ok',
    ]);
});
