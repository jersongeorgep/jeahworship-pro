<?php

namespace App\Contracts\Repositories;

interface DashboardStatsRepositoryInterface
{
    /**
     * Full dashboard payload used by the admin charts.
     *
     * @return array<string, mixed>
     */
    public function overview(): array;
}
