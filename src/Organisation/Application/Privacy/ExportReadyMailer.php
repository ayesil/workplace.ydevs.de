<?php

declare(strict_types=1);

namespace App\Organisation\Application\Privacy;

interface ExportReadyMailer
{
    /** Tells the requester that an export waits in the admin area; the mail holds no download link. */
    public function send(string $email, string $name, string $tenantName, string $locale): void;
}
