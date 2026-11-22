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
            return false;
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
