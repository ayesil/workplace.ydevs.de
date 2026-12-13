<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use Symfony\Component\HttpFoundation\Request;

final class RequestId
{
    public const string ATTRIBUTE = '_request_id';

    public const string HEADER = 'X-Request-Id';

    public static function of(Request $request): ?string
    {
        $id = $request->attributes->get(self::ATTRIBUTE);

        return \is_string($id) ? $id : null;
    }
}
