<?php

declare(strict_types=1);

namespace App\Tests\Fixtures\Messenger;

use App\Shared\Application\Tenancy\TenantContext;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/** Records which tenant each message was handled in (S01-T05). */
#[AsMessageHandler]
final class ProbeTenantMessageHandler
{
    /** @var list<array{string, string}> label, tenant ID */
    public static array $handled = [];

    public function __construct(private readonly TenantContext $context)
    {
    }

    public function __invoke(ProbeTenantMessage $message): void
    {
        self::$handled[] = [$message->label, $this->context->tenantId()->toString()];
    }
}
