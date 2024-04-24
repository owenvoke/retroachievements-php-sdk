<?php

declare(strict_types=1);

namespace RetroAchievements\Api\Actions;

use DateTimeImmutable;
use DateTimeInterface;

trait ManagesAchievements
{
    abstract protected function getApiUrl(string $endpoint, array $parameters = []): mixed;

    public function getAchievementsEarnedOnDay(string $user, string $date): mixed
    {
        return $this->getApiUrl('API_GetAchievementsEarnedOnDay.php', [
            'u' => $user,
            'd' => $date,
        ]);
    }

    /**
     * Strings are parsed by DateTimeImmutable, so an unparseable date throws
     * instead of being sent to the API as 0.
     */
    public function getAchievementsEarnedBetween(
        string $user,
        DateTimeInterface|string $startDate,
        DateTimeInterface|string $endDate,
    ): mixed {
        return $this->getApiUrl('API_GetAchievementsEarnedBetween.php', [
            'u' => $user,
            'f' => $this->toTimestamp($startDate),
            't' => $this->toTimestamp($endDate),
        ]);
    }

    protected function toTimestamp(DateTimeInterface|string $date): int
    {
        return ($date instanceof DateTimeInterface ? $date : new DateTimeImmutable($date))->getTimestamp();
    }
}
