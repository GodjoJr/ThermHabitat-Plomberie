<?php

namespace App\Preview;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

final readonly class PreviewListener
{
    public function __construct(private PreviewRenderer $renderer)
    {
    }

    #[AsEventListener(priority: 200)]
    public function onException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if ($exception instanceof PreviewRequested) {
            $event->allowCustomResponseCode();
            $event->setResponse($this->renderer->render($exception->content));
        }
    }
}
