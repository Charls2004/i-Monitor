<?php

namespace App\Observers;

use App\Services\SidebarCounts;
use Illuminate\Database\Eloquent\Model;

class SidebarCountsCacheObserver
{
    public function saved(Model $model): void
    {
        SidebarCounts::invalidateCache();
    }

    public function deleted(Model $model): void
    {
        SidebarCounts::invalidateCache();
    }

    public function restored(Model $model): void
    {
        SidebarCounts::invalidateCache();
    }
}
