<?php

declare(strict_types=1);

namespace RetroAchievements\Api;

use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use SensitiveParameter;

class RetroAchievements
{
    use MakesHttpRequests;
    use Actions\ManagesAchievements;
    use Actions\ManagesConsoles;
    use Actions\ManagesGames;
    use Actions\ManagesUsers;

    public const BASE_URI = 'https://retroachievements.org';

    public const API_VERSION = 1;

    protected ClientInterface $client;

    protected string $baseUri;

    public function __construct(
        public string $username,
        #[SensitiveParameter] public string $apiKey,
        string $baseUri = self::BASE_URI,
    ) {
        $this->baseUri = rtrim($baseUri, '/');

        $this->client = new Client([
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);
    }

    public function setClient(ClientInterface $client): self
    {
        $this->client = $client;

        return $this;
    }

    protected function getApiUrl(string $endpoint, array $parameters = []): mixed
    {
        return $this->get(
            sprintf('/API/%s?%s', $endpoint, http_build_query([
                'z' => $this->username,
                'y' => $this->apiKey,
            ] + $parameters))
        );
    }
}
