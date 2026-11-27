<?php

use App\Mcp\ContextDockOrigin;
use App\Mcp\ContextDockServer;
use Laravel\Mcp\Facades\Mcp;

Mcp::web('/mcp', ContextDockServer::class)
    ->middleware([ContextDockOrigin::class, \App\Http\Middleware\ContextAccess::class, 'throttle:context']);
