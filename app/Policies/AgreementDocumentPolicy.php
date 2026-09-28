<?php

namespace App\Policies;

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\User;

class AgreementDocumentPolicy
{
    /**
     * Determine whether the user can view/preview the document.
     */
    public function view(User $user, AgreementDocument $document): bool
    {
        return $user->can('view', $document->agreement);
    }

    /**
     * Determine whether the user can download the document.
     */
    public function download(User $user, AgreementDocument $document): bool
    {
        return $user->can('view', $document->agreement);
    }

    /**
     * Determine whether the user can delete the document.
     */
    public function delete(User $user, AgreementDocument $document): bool
    {
        return $user->can('deleteDocument', [$document->agreement, $document]);
    }
}
