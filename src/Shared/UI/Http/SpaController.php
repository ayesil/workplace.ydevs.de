<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use App\Shared\Infrastructure\Http\SecurityHeadersSubscriber;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves the built React app for every client-side route. API and health
 * routes are excluded, so unknown API paths stay JSON 404s.
 *
 * Each response gets a style nonce (S02-S03): the UI primitives add small
 * `<style>` elements (scroll lock), and the CSP allows only those that carry
 * the nonce. Scripts never get a nonce.
 */
final readonly class SpaController
{
    public function __construct(
        #[Autowire(param: 'app.spa_index')]
        private string $indexFile,
    ) {
    }

    #[Route(
        '/{path}',
        name: 'spa',
        requirements: ['path' => '(?!api(/|$)|health(/|$)|_).*'],
        defaults: ['path' => ''],
        methods: ['GET', 'HEAD'],
        priority: -100,
    )]
    public function __invoke(Request $request): Response
    {
        $html = is_file($this->indexFile) ? file_get_contents($this->indexFile) : false;
        if (false === $html) {
            return new Response(
                '<!doctype html><html lang="de"><meta charset="utf-8"><title>Workplace</title><p>Frontend not built. Run <code>ddev npm run build</code>.</p></html>',
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            );
        }

        $nonce = base64_encode(random_bytes(18));
        $request->attributes->set(SecurityHeadersSubscriber::STYLE_NONCE_ATTRIBUTE, $nonce);
        $html = preg_replace('/<head>/i', '<head><meta name="csp-nonce" content="'.$nonce.'">', $html, 1) ?? $html;

        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
