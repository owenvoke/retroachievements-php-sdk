<?php

declare(strict_types=1);

namespace RetroAchievements\Api\Actions;

trait ManagesUsers
{
    abstract protected function getApiUrl(string $endpoint, array $parameters = []): mixed;

    public function getTopTenUsers(): mixed
    {
        return $this->getApiUrl('API_GetTopTenUsers.php');
    }

    public function getUserRankAndScore(string $user): mixed
    {
        return $this->getApiUrl('API_GetUserRankAndScore.php', [
            'u' => $user,
        ]);
    }

    public function getUserProgress(string $user, string $gameIDCSV): mixed
    {
        $gameIDCSV = preg_replace('/\s+/', '', $gameIDCSV); // Remove all whitespace

        return $this->getApiUrl('API_GetUserProgress.php', [
            'u' => $user,
            'i' => $gameIDCSV,
        ]);
    }

    public function getUserRecentlyPlayedGames(string $user, int $count, int $offset = 0): mixed
    {
        return $this->getApiUrl('API_GetUserRecentlyPlayedGames.php', [
            'u' => $user,
            'c' => $count,
            'o' => $offset,
        ]);
    }

    public function getUserSummary(string $user, int $numRecentGames): mixed
    {
        return $this->getApiUrl('API_GetUserSummary.php', [
            'u' => $user,
            'g' => $numRecentGames,
            'a' => 5,
        ]);
    }

    public function getGameInfoAndUserProgress(string $user, int $gameID): mixed
    {
        return $this->getApiUrl('API_GetGameInfoAndUserProgress.php', [
            'u' => $user,
            'g' => $gameID,
        ]);
    }
}
