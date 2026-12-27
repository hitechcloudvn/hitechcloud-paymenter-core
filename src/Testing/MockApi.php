<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Testing;

use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use HiTechCloud\Reseller\Api;
use HiTechCloud\Reseller\ClientFactory;
use HiTechCloud\Reseller\Config;

/** Api over a Guzzle MockHandler that records requests (unit tests only, no network). */
final class MockApi
{
    /** @var list<array<string, mixed>> */
    public array $history = [];
    public Api $api;

    /**
     * @param list<array{0: int, 1: array<mixed>}> $responses
     * @param array<string, mixed> $config
     */
    public function __construct(array $responses, array $config = [])
    {
        $mock = new MockHandler(array_map(
            static fn (array $r): Response => new Response($r[0], ['Content-Type' => 'application/json'], (string) json_encode($r[1])),
            $responses
        ));
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $cfg = Config::fromArray($config + ['token' => 'hbuat_test', 'environment' => 'ote']);
        $this->api = new Api($cfg, ClientFactory::create($cfg, ['handler' => $stack, 'sleep' => static function (): void {
        }]));
    }

    /** @return list<string> */
    public function calls(): array
    {
        return array_map(static fn (array $h): string => $h['request']->getMethod() . ' ' . preg_replace('#^/api#', '', $h['request']->getUri()->getPath()), $this->history);
    }

    /** @return array<mixed> */
    public function body(int $i): array
    {
        return (array) json_decode((string) $this->history[$i]['request']->getBody(), true);
    }
}
