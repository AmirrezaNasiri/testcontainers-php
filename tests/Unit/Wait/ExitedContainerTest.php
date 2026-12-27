<?php

declare(strict_types=1);

namespace Testcontainers\Tests\Unit\Wait;

use Docker\API\Model\ContainersIdJsonGetResponse200;
use Docker\API\Model\ContainerState;
use Docker\Docker as DockerClient;
use PHPUnit\Framework\TestCase;
use Testcontainers\Container\StartedTestContainer;
use Testcontainers\Exception\ContainerNotRunningException;
use Testcontainers\Exception\ContainerWaitingTimeoutException;
use Testcontainers\Wait\WaitForContainer;
use Testcontainers\Wait\WaitForHostPort;
use Testcontainers\Wait\WaitForHttp;
use Testcontainers\Wait\WaitForLog;
use Testcontainers\Wait\WaitStrategy;

/**
 * @covers \Testcontainers\Wait\BaseWaitStrategy
 * @covers \Testcontainers\Wait\WaitForContainer
 * @covers \Testcontainers\Wait\WaitForHostPort
 * @covers \Testcontainers\Wait\WaitForHttp
 * @covers \Testcontainers\Wait\WaitForLog
 */
class ExitedContainerTest extends TestCase
{
    /**
     * @dataProvider provideStrategies
     */
    public function testStopsWaitingWhenContainerHasExited(WaitStrategy $strategy): void
    {
        $startTime = microtime(true);

        try {
            $strategy->wait($this->createContainer('exited', 3));
            self::fail('Expected the wait to stop for an exited container');
        } catch (ContainerNotRunningException $e) {
            self::assertSame('Container container-id exited with code 3 while waiting for it', $e->getMessage());
            self::assertSame('container-id', $e->getContainerId());
        }

        // Every strategy here has its default timeout, which is far longer
        self::assertLessThan(5, microtime(true) - $startTime);
    }

    /**
     * @return iterable<string, array{WaitStrategy}>
     */
    public static function provideStrategies(): iterable
    {
        yield 'log' => [new WaitForLog('ready')];
        yield 'http' => [new WaitForHttp(80)];
        yield 'host port' => [new WaitForHostPort()];
        yield 'container' => [new WaitForContainer()];
    }

    public function testLogWaitPassesWhenContainerLoggedTheMessageBeforeExiting(): void
    {
        $this->expectNotToPerformAssertions();

        (new WaitForLog('ready'))->wait($this->createContainer('exited', 0, "starting\nready\n"));
    }

    public function testLogWaitKeepsWaitingWhileContainerIsRunning(): void
    {
        $this->expectException(ContainerWaitingTimeoutException::class);

        (new WaitForLog('ready', false, 50, 10))->wait($this->createContainer('running', 0, "starting\n"));
    }

    private function createContainer(string $status, int $exitCode, string $logs = ''): StartedTestContainer
    {
        $state = (new ContainerState())->setStatus($status)->setExitCode($exitCode);
        $docker = $this->createStub(DockerClient::class);
        $docker->method('containerInspect')->willReturn((new ContainersIdJsonGetResponse200())->setState($state));

        $container = $this->createStub(StartedTestContainer::class);
        $container->method('getId')->willReturn('container-id');
        $container->method('getClient')->willReturn($docker);
        $container->method('logs')->willReturn($logs);

        return $container;
    }
}
