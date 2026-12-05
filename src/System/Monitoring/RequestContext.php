<?php

declare(strict_types=1);

namespace VEngine\System\Monitoring;

final class RequestContext
{
    private string $requestId = '';

    public function setRequestId(string $requestId): void
    {
        if (preg_match('/\A[a-f0-9]{32}\z/', $requestId) !== 1) {
            throw new \InvalidArgumentException('Request ID должен быть 128-битным hex-значением');
        }

        $this->requestId = $requestId;
    }

    public function requestId(): string
    {
        return $this->requestId;
    }
}
