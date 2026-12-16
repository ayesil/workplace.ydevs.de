<?php

declare(strict_types=1);

namespace App\Shared\Application\Transaction;

/**
 * One use case = one transaction (docs/01-rules/02-backend-rules.md §6).
 */
interface TransactionRunner
{
    /**
     * @template T
     *
     * @param callable(): T $operation
     *
     * @return T
     */
    public function run(callable $operation): mixed;
}
