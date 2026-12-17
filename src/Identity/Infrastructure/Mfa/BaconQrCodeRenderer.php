<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Mfa;

use App\Identity\Application\Mfa\QrCodeRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use SensitiveParameter;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

/** Rendered on the server, so the secret never reaches a third-party QR service. */
#[AsAlias(QrCodeRenderer::class)]
final readonly class BaconQrCodeRenderer implements QrCodeRenderer
{
    public function svgDataUri(#[SensitiveParameter] string $content): string
    {
        $svg = new Writer(new ImageRenderer(new RendererStyle(240, 2), new SvgImageBackEnd()))->writeString($content);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
