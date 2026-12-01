<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * @var list<string>
     */
    private const ACCENTS = [
        'neutral',
        'blue',
        'green',
        'violet',
        'rose',
        'orange',
        'teal',
        'amber',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        View::share('appearance', $request->cookie('appearance') ?? 'system');
        View::share('accent', $this->resolveAccent($request->cookie('accent')));

        return $next($request);
    }

    private function resolveAccent(mixed $value): string
    {
        if (! is_string($value) || ! in_array($value, self::ACCENTS, true)) {
            return 'neutral';
        }

        return $value;
    }
}
