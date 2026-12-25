<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\Team;
use App\Models\User;
use App\Repository\TeamRepository;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Remembers the shared team a user opens, so uploads without a team context land there and the
 * panel opens it next time.
 */
class RememberCurrentTeam
{
    public function __construct(private readonly TeamRepository $teams)
    {
    }

    /**
     * @param Request $request
     * @param Closure(Request): Response $next
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Filament::auth()->user();
        $tenant = Filament::getTenant();

        if ($user instanceof User && $tenant instanceof Team) {
            $this->teams->rememberCurrentTeam($user, $tenant);
        }

        return $next($request);
    }
}
