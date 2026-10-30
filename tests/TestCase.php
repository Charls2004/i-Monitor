<?php

namespace Tests;

use App\Models\User;
use App\Services\UserAgreementService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Schema;

abstract class TestCase extends BaseTestCase
{
    /**
     * Existing feature tests predate the universal agreement gate. Their users
     * represent users who already have normal system access, so acknowledge the
     * current documents automatically. Agreement-specific tests use the explicit
     * unacknowledged helper below.
     */
    public function actingAs($user, $guard = null)
    {
        if ($user instanceof User && $user->exists && Schema::hasTable('user_agreements')) {
            $this->app->make(UserAgreementService::class)->acknowledge($user);
        }

        return parent::actingAs($user, $guard);
    }

    protected function actingAsUnacknowledged(User $user, ?string $guard = null): static
    {
        parent::actingAs($user, $guard);

        return $this;
    }
}
