<?php

declare(strict_types=1);

namespace Testcontainers\Wait;

use Docker\API\Model\ContainersIdJsonGetResponse200;
use Testcontainers\Container\StartedTestContainer;
use Testcontainers\Exception\ContainerNotRunningException;

abstract class BaseWaitStrategy implements WaitStrategy
{
    public const DEFAULT_TIMEOUT = 60_000;

    public const DEFAULT_POLL_INTERVAL = 500;

    public function __construct(
        protected int $timeout = self::DEFAULT_TIMEOUT,
        protected int $pollInterval = self::DEFAULT_POLL_INTERVAL
    ) {
    }

    abstract public function wait(StartedTestContainer $container): void;

    public function withTimeout(int $timeout): static
    {
        $this->timeout = $timeout;
        return $this;
    }

    public function withPollInterval(int $pollInterval): static
    {
        $this->pollInterval = $pollInterval;
        return $this;
    }

    /**
     * The error to stop waiting with once the container has exited, or null while it can still become ready.
     */
    protected function exitError(StartedTestContainer $container): ?ContainerNotRunningException
    {
        /** @var ContainersIdJsonGetResponse200|null $containerInspect */
        $containerInspect = $container->getClient()->containerInspect($container->getId());
        $state = $containerInspect?->getState();

        if (!in_array($state?->getStatus(), ['exited', 'dead'], true)) {
            return null;
        }

        return new ContainerNotRunningException(
            sprintf('Container %s exited with code %d while waiting for it', $container->getId(), $state->getExitCode() ?? 0),
            $container->getId()
        );
    }
}
