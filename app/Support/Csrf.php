<?php

declare(strict_types=1);

namespace Streambase\Support;

final class Csrf
{
    public function __construct(private readonly SessionManager $sessions)
    {
    }

    public function token(): string
    {
        return $this->sessions->csrfToken();
    }

    public function validate(?string $token): bool
    {
        return $this->sessions->validateCsrf($token);
    }
}
