<?php

declare(strict_types=1);

namespace App\Http\Middleware\Api;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Names the supported version of the tus upload protocol and refuses clients that need another one.
 */
final class SpeakTusProtocol
{
    public const string VERSION = '1.0.0';

    public function handle(Request $request, Closure $next): Response
    {
        $wanted = $request->header('Tus-Resumable', self::VERSION);
        $response = $wanted === self::VERSION || $request->isMethod('OPTIONS')
            ? $next($request)
            : response()->json(['message' => 'Unsupported version of the tus protocol.'], 412, [
                'Tus-Version' => self::VERSION,
            ]);
        $response->headers->set('Tus-Resumable', self::VERSION);

        return $response;
    }
}
