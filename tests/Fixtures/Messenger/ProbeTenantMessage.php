<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Messenger;

use App\Shared\Application\Message\AsyncMessage;
use App\Shared\Application\Message\TenantScopedMessage;

final readonly class ProbeTenantMessage implements TenantScopedMessage, AsyncMessage
{
    public function __construct(public string $label)
    {
    }
}
