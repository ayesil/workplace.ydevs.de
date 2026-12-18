<?php

declare(strict_types=1);

namespace App\Organisation\Domain\Privacy;

enum ExportStatus: string
{
    case Queued = 'queued';
    case Ready = 'ready';
    case Downloaded = 'downloaded';
}
