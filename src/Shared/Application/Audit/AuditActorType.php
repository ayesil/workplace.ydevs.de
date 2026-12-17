<?php

declare(strict_types=1);

namespace App\Shared\Application\Audit;

enum AuditActorType: string
{
    case Member = 'member';
    case Anonymous = 'anonymous';
    case System = 'system';
    case PlatformOperator = 'platform_operator';
}
