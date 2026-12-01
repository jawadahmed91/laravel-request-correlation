<?php

declare(strict_types=1);

namespace LaravelExamples\RequestCorrelation;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Log\Context\Repository;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

final class CorrelateRequests
{
    public function __construct(private readonly Repository $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) Str::uuid();
        $request->attributes->set('request_id', $id);

        return $this->context->scope(function () use ($request, $next, $id): Response {
            $response = $next($request);
            $response->headers->set('X-Request-ID', $id);

            return $response;
        }, ['request_id' => $id]);
    }
}
