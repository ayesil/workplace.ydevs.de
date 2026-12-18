<?php

declare(strict_types=1);

namespace App\Shared\Application\Problem;

/**
 * Extra members of a Problem Details body (RFC 9457 §3.2), for example a
 * suggested value. Values must not contain personal data or secrets.
 */
interface ProblemExtensions
{
    /**
     * @return array<string, scalar>
     */
    public function problemExtensions(): array;
}
