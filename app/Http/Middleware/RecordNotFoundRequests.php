<?php

namespace App\Http\Middleware;

use App\Models\NotFoundLog;
use App\Support\ArticleAnalytics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RecordNotFoundRequests
{
    public function __construct(private ArticleAnalytics $analytics) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $response = $next($request);
        } catch (HttpExceptionInterface $exception) {
            if ($exception->getStatusCode() === Response::HTTP_NOT_FOUND) {
                $this->record($request);
            }

            throw $exception;
        }

        if (
            $request->isMethod('GET')
            && ! $request->is('admin/*')
            && $response->getStatusCode() === Response::HTTP_NOT_FOUND
            && ! $this->analytics->isBot((string) $request->userAgent())
        ) {
            $this->record($request);
        }

        return $response;
    }

    private function record(Request $request): void
    {
        if (
            ! $request->isMethod('GET')
            || $request->is('admin/*')
            || $this->analytics->isBot((string) $request->userAgent())
        ) {
            return;
        }

        NotFoundLog::log(
            mb_substr($request->path(), 0, 255),
            $this->analytics->referrerCategory($request),
            $this->analytics->hashUserAgent($request->userAgent()),
            $this->analytics->hashIp($request->ip()),
        );
    }
}
