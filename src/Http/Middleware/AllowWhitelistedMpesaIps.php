<?php

declare(strict_types=1);

namespace Atendwa\MpesaArtisan\Http\Middleware;

use Atendwa\MpesaArtisan\Core\IPWhitelist;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AllowWhitelistedMpesaIps
{
    /**
     * @param  Closure(Request): (Response|JsonResponse)  $next
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response|JsonResponse {
        $ipWhitelist = app(IPWhitelist::class);

        if ($ipWhitelist->disabled() || $ipWhitelist->allows($request->ip() ?? '')) {
            return $next($request);
        }

        return $ipWhitelist->block();
    }
}
