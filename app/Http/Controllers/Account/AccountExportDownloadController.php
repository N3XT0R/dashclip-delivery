<?php

declare(strict_types=1);

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Account\AccountExportFileService;
use App\Services\Auth\ImpersonationService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Delivers a data export to the person it is about, and to nobody else.
 */
final class AccountExportDownloadController extends Controller
{
    public function __invoke(
        Request $request,
        User $user,
        string $file,
        AccountExportFileService $files,
        ImpersonationService $impersonation,
    ): BinaryFileResponse {
        abort_unless($user->is($request->user()) && !$impersonation->isActive(), 403);
        abort_unless($files->exists($user, $file), 404);

        return response()->download($files->absolutePath($user, $file), 'dashclip-export.zip', [
            'Cache-Control' => 'no-store, private',
        ]);
    }
}
