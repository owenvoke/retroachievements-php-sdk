<?php

declare(strict_types=1);

namespace Tests;

use DateTimeImmutable;
use DateTimeZone;
use Exception;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use ReflectionParameter;
use RetroAchievements\Api\Exceptions\GenericException;
use RetroAchievements\Api\Exceptions\NotFoundException;
use RetroAchievements\Api\Exceptions\UnauthorizedException;
use RetroAchievements\Api\RetroAchievements;
use SensitiveParameter;

class RetroAchievementsTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    private function client(Response ...$responses): RetroAchievements
    {
        $this->history = [];

        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->history));

        // A bare client, as a user might pass in: no base_uri or http_errors config.
        return (new RetroAchievements('user', 'key'))->setClient(new Client(['handler' => $stack]));
    }

    private function lastQuery(): array
    {
        parse_str($this->history[array_key_last($this->history)]['request']->getUri()->getQuery(), $query);

        return $query;
    }

    #[Test]
    public function it_sends_credentials_and_parameters_to_the_endpoint(): void
    {
        $ra = $this->client(new Response(200, [], '{"ID":1,"Title":"Sonic"}'));

        $this->assertSame(['ID' => 1, 'Title' => 'Sonic'], $ra->getGameInfo(1));

        $request = $this->history[0]['request'];
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('https://retroachievements.org/API/API_GetGame.php', (string) $request->getUri()->withQuery(''));
        $this->assertSame(['z' => 'user', 'y' => 'key', 'i' => '1'], $this->lastQuery());
    }

    #[Test]
    public function it_returns_an_empty_array_for_an_empty_json_list(): void
    {
        $this->assertSame([], $this->client(new Response(200, [], '[]'))->getGameList(999));
    }

    #[Test]
    public function it_throws_on_invalid_json(): void
    {
        $this->expectException(GenericException::class);

        $this->client(new Response(200, [], '<html>oops</html>'))->getConsoleIDs();
    }

    #[Test]
    public function it_maps_error_statuses_to_sdk_exceptions_even_with_a_custom_client(): void
    {
        $cases = [404 => NotFoundException::class, 401 => UnauthorizedException::class, 500 => GenericException::class];

        foreach ($cases as $status => $exception) {
            try {
                $this->client(new Response($status, [], 'error body'))->getConsoleIDs();
                $this->fail("No exception thrown for {$status}");
            } catch (Exception $e) {
                $this->assertInstanceOf($exception, $e);
                $this->assertSame('error body', $e->getMessage());
            }
        }
    }

    #[Test]
    public function it_converts_dates_to_timestamps(): void
    {
        $ra = $this->client(new Response(200, [], '[]'), new Response(200, [], '[]'));
        $utc = new DateTimeZone('UTC');

        $ra->getAchievementsEarnedBetween('user', new DateTimeImmutable('2024-01-01', $utc), new DateTimeImmutable('2024-01-02', $utc));
        $this->assertSame(['1704067200', '1704153600'], [$this->lastQuery()['f'], $this->lastQuery()['t']]);

        $ra->getAchievementsEarnedBetween('user', '2024-01-01 00:00:00 UTC', '@1704153600');
        $this->assertSame(['1704067200', '1704153600'], [$this->lastQuery()['f'], $this->lastQuery()['t']]);
    }

    #[Test]
    public function it_rejects_unparseable_dates_before_sending_a_request(): void
    {
        $ra = $this->client();

        try {
            $ra->getAchievementsEarnedBetween('user', 'not a date', 'now');
            $this->fail('No exception thrown');
        } catch (Exception) {
            $this->assertSame([], $this->history);
        }
    }

    #[Test]
    public function it_uses_a_custom_base_uri(): void
    {
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], '[]')]));
        $stack->push(Middleware::history($this->history));

        (new RetroAchievements('user', 'key', 'https://example.test/'))
            ->setClient(new Client(['handler' => $stack]))
            ->getConsoleIDs();

        $this->assertSame('https://example.test/API/API_GetConsoleIDs.php', (string) $this->history[0]['request']->getUri()->withQuery(''));
    }

    #[Test]
    public function it_redacts_the_api_key_from_stack_traces(): void
    {
        $parameter = new ReflectionParameter([RetroAchievements::class, '__construct'], 'apiKey');

        $this->assertCount(1, $parameter->getAttributes(SensitiveParameter::class));
    }
}
