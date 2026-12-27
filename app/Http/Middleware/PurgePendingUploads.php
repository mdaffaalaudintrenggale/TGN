<?php

namespace App\Http\Middleware;

use App\Support\FileCleanup;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PurgePendingUploads
{
    public function __construct(private readonly FileCleanup $fileCleanup) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->fileCleanup->purgeDueIfNeeded();

        return $next($request);
    }
}
