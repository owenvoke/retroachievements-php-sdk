<?php

declare(strict_types=1);

namespace RetroAchievements\Api\Actions;

trait ManagesConsoles
{
    abstract protected function getApiUrl(string $endpoint, array $parameters = []): mixed;

    public function getConsoleIDs(): mixed
    {
        return $this->getApiUrl('API_GetConsoleIDs.php');
    }
}
