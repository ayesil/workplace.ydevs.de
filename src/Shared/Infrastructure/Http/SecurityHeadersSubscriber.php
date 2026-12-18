<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Security headers for every response (docs/01-rules/04-security-privacy-rules.md §3).
 * The SPA build has no inline scripts. Styles injected at runtime need the
 * per-response nonce that SpaController sets (S02-S03).
 */
final class SecurityHeadersSubscriber
{
    public const string CSP_HTML = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; font-src 'self'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'";

    public const string STYLE_NONCE_ATTRIBUTE = '_csp_style_nonce';

    public const string CSP_API = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";

    public const string PERMISSIONS_POLICY = 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()';

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -1024)]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();

        // The dev profiler manages its own CSP nonces.
        if (str_starts_with($path, '/_profiler') || str_starts_with($path, '/_wdt')) {
            return;
        }

        $headers = $event->getResponse()->headers;
        $isHtml = str_contains((string) $headers->get('Content-Type', ''), 'text/html');

        $csp = $isHtml ? self::CSP_HTML : self::CSP_API;
        $nonce = $request->attributes->get(self::STYLE_NONCE_ATTRIBUTE);
        if ($isHtml && \is_string($nonce)) {
            $csp = str_replace("style-src 'self';", "style-src 'self' 'nonce-".$nonce."';", $csp);
        }
        if ($isHtml && $request->isSecure()) {
            $csp .= '; upgrade-insecure-requests';
        }
        $headers->set('Content-Security-Policy', $csp);
        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', self::PERMISSIONS_POLICY);
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $headers->set('Cross-Origin-Resource-Policy', 'same-origin');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
    }
}
