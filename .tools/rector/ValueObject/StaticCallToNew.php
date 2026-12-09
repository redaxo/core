<?php

declare(strict_types=1);

namespace Redaxo\Rector\ValueObject;

final readonly class StaticCallToNew
{
    public function __construct(
        public string $class,
        public string $method,
    ) {}
}
