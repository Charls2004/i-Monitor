<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserAgreement;
use Illuminate\Support\Facades\DB;

class UserAgreementService
{
    /** @return array{privacy_policy_version: string, terms_of_use_version: string} */
    public function currentVersions(): array
    {
        return [
            'privacy_policy_version' => (string) config('agreements.privacy_policy_version'),
            'terms_of_use_version' => (string) config('agreements.terms_of_use_version'),
        ];
    }

    public function hasCurrentAgreement(User $user): bool
    {
        return $user->agreements()
            ->where($this->currentVersions())
            ->where('status', 'acknowledged')
            ->exists();
    }

    public function acknowledge(User $user): UserAgreement
    {
        return DB::transaction(function () use ($user): UserAgreement {
            return UserAgreement::firstOrCreate(
                ['user_id' => $user->getKey()] + $this->currentVersions(),
                [
                    'status' => 'acknowledged',
                    'acknowledged_at' => now(),
                ]
            );
        });
    }
}
