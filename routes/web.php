<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => response()->json(['service' => 'ContextDock', 'mcp' => '/mcp', 'health' => '/up']));
