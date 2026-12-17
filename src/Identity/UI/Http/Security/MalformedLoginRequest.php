<?php

declare(strict_types=1);

namespace App\Identity\UI\Http\Security;

use Symfony\Component\Security\Core\Exception\AuthenticationException;

final class MalformedLoginRequest extends AuthenticationException
{
}
