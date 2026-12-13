<?php

declare(strict_types=1);

namespace App\Shared\UI\Http;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Serves the built React app for every client-side route. API and health
 * routes are excluded, so unknown API paths stay JSON 404s.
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
    public function __invoke(): Response
    {
        $html = is_file($this->indexFile) ? file_get_contents($this->indexFile) : false;
        if (false === $html) {
            return new Response(
                '<!doctype html><html lang="de"><meta charset="utf-8"><title>Workplace</title><p>Frontend not built. Run <code>ddev npm run build</code>.</p></html>',
                Response::HTTP_SERVICE_UNAVAILABLE,
                ['Content-Type' => 'text/html; charset=UTF-8'],
            );
        }

        return new Response($html, Response::HTTP_OK, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-cache, must-revalidate',
        ]);
    }
}
