<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MemoryLogger
{
    public function handle(Request $request, Closure $next)
    {
        // Log memory at the start
        Log::info('[MemoryLogger] Before request: ' . round(memory_get_usage() / 1024) . ' KB');

        $response = $next($request);

        // Log memory after request
        Log::info('[MemoryLogger] After request: ' . round(memory_get_usage() / 1024) . ' KB');

        return $response;
    }
}
