<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

class DocumentPolicy
{
    public function view(User $user, Document $document): bool
    {
        if ($user->hasRole('admin')) {
            return true;
        }

        if ($user->hasAnyRole(['driver', 'department_head'])) {
            if ($document->document_type === 'insurance_document') {
                return false;
            }

            $document->loadMissing(['vehicle', 'maintenance.vehicle']);
            $vehicle = $document->vehicle ?: $document->maintenance?->vehicle;

            if (! $vehicle || ! filled($user->department)) {
                return false;
            }

            $department = mb_strtolower(trim($user->department));

            return mb_strtolower(trim((string) $vehicle->department)) === $department
                || mb_strtolower(trim((string) $vehicle->assigned_to)) === $department;
        }

        if (in_array($document->document_type, ['request_form', 'approved_receipt'], true)) {
            return $user->hasRole('staff2');
        }

        return $user->hasRole('staff1');
    }

    public function download(User $user, Document $document): bool
    {
        return $this->view($user, $document);
    }
}
