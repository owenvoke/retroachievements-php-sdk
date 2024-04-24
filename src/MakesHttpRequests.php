<?php

declare(strict_types=1);

namespace RetroAchievements\Api;

use JsonException;
use Psr\Http\Message\ResponseInterface;
use RetroAchievements\Api\Exceptions\GenericException;
use RetroAchievements\Api\Exceptions\NotFoundException;
use RetroAchievements\Api\Exceptions\UnauthorizedException;

trait MakesHttpRequests
{
    protected function get(string $uri): mixed
    {
        // Set per request (not only on the default client) so that clients
        // given to setClient() still produce this SDK's exceptions.
        $response = $this->client->request('GET', $this->baseUri.$uri, [
            'http_errors' => false,
        ]);

        if (! $this->isSuccessful($response)) {
            $this->handleRequestError($response);
        }

        try {
            return json_decode((string) $response->getBody(), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new GenericException('Invalid JSON in API response: '.$e->getMessage(), previous: $e);
        }
    }

    protected function isSuccessful(ResponseInterface $response): bool
    {
        return $response->getStatusCode() >= 200 && $response->getStatusCode() < 300;
    }

    protected function handleRequestError(ResponseInterface $response): never
    {
        $body = (string) $response->getBody();

        throw match ($response->getStatusCode()) {
            404 => new NotFoundException($body),
            401 => new UnauthorizedException($body),
            default => new GenericException($body),
        };
    }
}
