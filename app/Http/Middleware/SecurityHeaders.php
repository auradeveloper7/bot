<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $allowTelegramFrame = $this->isMiniAppRequest($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        if ($allowTelegramFrame) {
            // Telegram Mini App WebView/iframe — DENY blocks "refused to connect".
            $response->headers->remove('X-Frame-Options');
        } else {
            $response->headers->set('X-Frame-Options', 'DENY');
        }
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set(
            'Permissions-Policy',
            'camera=(), microphone=(), geolocation=(), payment=(), usb=()'
        );
        $response->headers->set(
            'Content-Security-Policy',
            $this->contentSecurityPolicy($allowTelegramFrame),
        );

        if ($request->secure() && app()->environment('production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=31536000; includeSubDomains'
            );
        }

        return $response;
    }

    private function isMiniAppRequest(Request $request): bool
    {
        return $request->is('m/*') || $request->routeIs('miniapp.*');
    }

    private function contentSecurityPolicy(bool $allowTelegramFrame): string
    {
        $scriptSrc = ["'self'"];
        $styleSrc = ["'self'", "'unsafe-inline'", 'https://fonts.bunny.net'];
        $connectSrc = ["'self'"];
        $fontSrc = ["'self'", 'https://fonts.bunny.net'];

        if ($allowTelegramFrame) {
            // Official Telegram WebApp JS (required for reliable Telegram Web detection).
            $scriptSrc[] = 'https://telegram.org';
        }

        if (app()->environment('local') && ! app()->runningUnitTests()) {
            // Allow both localhost and 127.0.0.1 — Vite may bind either, and browsers
            // treat them as distinct origins for CSP (mismatch = blank Inertia pages).
            $viteHosts = ['http://localhost:5173', 'http://127.0.0.1:5173'];
            $scriptSrc[] = "'unsafe-inline'";
            $scriptSrc[] = "'unsafe-eval'";
            foreach ($viteHosts as $vite) {
                $scriptSrc[] = $vite;
                $styleSrc[] = $vite;
                $connectSrc[] = $vite;
            }
            $connectSrc[] = 'ws://localhost:5173';
            $connectSrc[] = 'ws://127.0.0.1:5173';
        }

        $frameAncestors = $allowTelegramFrame
            ? "frame-ancestors 'self' https://web.telegram.org https://webk.telegram.org https://webz.telegram.org https://telegram.org"
            : "frame-ancestors 'none'";

        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            $frameAncestors,
            'script-src '.implode(' ', $scriptSrc),
            'style-src '.implode(' ', $styleSrc),
            'font-src '.implode(' ', $fontSrc),
            'connect-src '.implode(' ', $connectSrc),
            "img-src 'self' data: blob:",
        ];

        return implode('; ', $directives);
    }
}
