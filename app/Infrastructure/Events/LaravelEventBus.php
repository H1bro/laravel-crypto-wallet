<?php

namespace App\Infrastructure\Events;

use App\Application\Contracts\EventBus;
use Illuminate\Support\Facades\Event;

class LaravelEventBus implements EventBus
{
    public function publish(object ...$events): void
    {
        foreach ($events as $event) {
            Event::dispatch($event);
        }
    }
}
