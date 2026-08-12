<?php

declare(strict_types=1);

namespace PhpReplay\Integration\Symfony;

use PhpReplay\Integration\HttpFoundationConverter;
use PhpReplay\Recording\Recorder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

final readonly class ReplaySubscriber implements EventSubscriberInterface
{
    private bool $enabled;

    public function __construct(
        private Recorder $recorder,
        private HttpFoundationConverter $converter = new HttpFoundationConverter(),
        ?bool $enabled = null,
    ) {
        $this->enabled = $enabled ?? getenv('PHP_REPLAY_RECORD') === '1';
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::RESPONSE => ['onResponse', -1024]];
    }

    public function onResponse(ResponseEvent $event): void
    {
        if (!$this->enabled || !$event->isMainRequest()) {
            return;
        }

        $response = $this->converter->response($event->getResponse());
        if ($response === null) {
            return;
        }

        $this->recorder->record($this->converter->request($event->getRequest()), $response);
    }
}
