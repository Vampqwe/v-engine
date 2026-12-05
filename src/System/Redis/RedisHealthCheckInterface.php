<?php

declare(strict_types=1);

namespace VEngine\System\Redis;

interface RedisHealthCheckInterface
{
    public function ping(): bool;
}
