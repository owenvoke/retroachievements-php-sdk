<?php

declare(strict_types=1);

namespace RetroAchievements\Api\Actions;

trait ManagesGames
{
    abstract protected function getApiUrl(string $endpoint, array $parameters = []): mixed;

    public function getGameInfo(int $gameID): mixed
    {
        return $this->getApiUrl('API_GetGame.php', [
            'i' => $gameID,
        ]);
    }

    public function getGameInfoExtended(int $gameID): mixed
    {
        return $this->getApiUrl('API_GetGameExtended.php', [
            'i' => $gameID,
        ]);
    }

    public function getGameList(int $consoleID): mixed
    {
        return $this->getApiUrl('API_GetGameList.php', [
            'i' => $consoleID,
        ]);
    }
}
