<?php

namespace App\Application\Contracts;

interface EventBus
{
    public function publish(object ...$events): void;
}
