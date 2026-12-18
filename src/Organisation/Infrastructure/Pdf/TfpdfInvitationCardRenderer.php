<?php

declare(strict_types=1);

namespace App\Organisation\Infrastructure\Pdf;

use App\Organisation\Application\Invitation\InvitationCardRenderer;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Translation\TranslatorInterface;
use tFPDF;

/**
 * QR invitation cards (S03-B10, S03-O02). Pure PHP: tFPDF with the bundled
 * DejaVu font (UTF-8, so Turkish and Polish names print correctly) and the
 * QR modules drawn as rectangles, so no image extension is needed. The QR
 * code holds only the invitation URL; the card shows only the first name.
 */
#[AsAlias(InvitationCardRenderer::class)]
final readonly class TfpdfInvitationCardRenderer implements InvitationCardRenderer
{
    private const float CARD_WIDTH = 90.0;

    private const float CARD_HEIGHT = 64.0;

    private const float LEFT = 15.0;

    private const float TOP = 16.0;

    private const int PER_PAGE = 8;

    public function __construct(
        private TranslatorInterface $translator,
        #[Autowire(env: 'DEFAULT_URI')]
        private string $appUrl,
    ) {
    }

    public function render(string $tenantName, string $tenantSlug, array $cards, string $locale): string
    {
        $pdf = new tFPDF('P', 'mm', 'A4');
        $pdf->SetCreator('Workplace', true);
        $pdf->SetTitle($this->text('title', ['tenant' => $tenantName], $locale), true);
        $pdf->SetAutoPageBreak(false);
        $pdf->AddFont('DejaVu', '', 'DejaVuSans.ttf', true);
        $pdf->AddFont('DejaVu', 'B', 'DejaVuSans-Bold.ttf', true);
        $base = rtrim($this->appUrl, '/');
        $codeUrl = preg_replace('#^https?://#', '', $base).'/'.$tenantSlug.'/invite';

        foreach (array_values($cards) as $index => $card) {
            if (0 === $index % self::PER_PAGE) {
                $pdf->AddPage();
            }
            $slot = $index % self::PER_PAGE;
            $x = self::LEFT + ($slot % 2) * self::CARD_WIDTH;
            $y = self::TOP + intdiv($slot, 2) * self::CARD_HEIGHT;

            $pdf->SetDrawColor(180, 186, 196);
            $pdf->SetLineWidth(0.2);
            $pdf->Rect($x, $y, self::CARD_WIDTH, self::CARD_HEIGHT);

            $pdf->SetTextColor(28, 31, 36);
            $pdf->SetFont('DejaVu', 'B', 10);
            $pdf->SetXY($x + 5, $y + 5);
            $pdf->Cell(self::CARD_WIDTH - 10, 5, $tenantName);
            $pdf->SetFont('DejaVu', '', 8.5);
            $pdf->SetXY($x + 5, $y + 11);
            $pdf->Cell(self::CARD_WIDTH - 10, 4, null === $card['firstName'] ? $this->text('welcome', [], $locale) : $this->text('welcome_name', ['name' => $card['firstName']], $locale));

            $this->qr($pdf, $base.'/invite#'.$card['token'], $x + 5, $y + 18, 32.0);

            $textX = $x + 40;
            $pdf->SetXY($textX, $y + 18);
            $pdf->MultiCell(self::CARD_WIDTH - 45, 3.6, $this->text('scan', [], $locale), 0, 'L');
            $pdf->SetXY($textX, self::y($pdf) + 1.5);
            $pdf->MultiCell(self::CARD_WIDTH - 45, 3.6, $this->text('or_code', ['url' => $codeUrl], $locale), 0, 'L');
            $pdf->SetFont('DejaVu', 'B', 15);
            $pdf->SetXY($textX, self::y($pdf) + 1.5);
            $pdf->Cell(self::CARD_WIDTH - 45, 7, implode(' ', str_split($card['code'], 3)));

            $pdf->SetFont('DejaVu', '', 7.5);
            $pdf->SetTextColor(74, 81, 96);
            $pdf->SetXY($x + 5, $y + self::CARD_HEIGHT - 9);
            $pdf->Cell(self::CARD_WIDTH - 10, 4, $this->text('valid_until', ['date' => $card['expiresAt']->format('d.m.Y')], $locale));
        }

        $output = $pdf->Output('S');

        return \is_string($output) ? $output : throw new RuntimeException('The PDF could not be created.');
    }

    private static function y(tFPDF $pdf): float
    {
        $y = $pdf->GetY();

        return is_numeric($y) ? (float) $y : 0.0;
    }

    private function qr(tFPDF $pdf, string $content, float $x, float $y, float $size): void
    {
        $matrix = Encoder::encode($content, ErrorCorrectionLevel::M())->getMatrix();
        $modules = $matrix->getWidth();
        // Four modules of quiet zone around the code.
        $unit = $size / ($modules + 8);
        $pdf->SetFillColor(0, 0, 0);
        for ($row = 0; $row < $modules; ++$row) {
            for ($column = 0; $column < $modules; ++$column) {
                if (1 === $matrix->get($column, $row)) {
                    $pdf->Rect($x + (4 + $column) * $unit, $y + (4 + $row) * $unit, $unit, $unit, 'F');
                }
            }
        }
    }

    /**
     * @param array<string, string> $parameters
     */
    private function text(string $key, array $parameters, string $locale): string
    {
        return $this->translator->trans('invitation_card.'.$key, $parameters, 'emails', $locale);
    }
}
