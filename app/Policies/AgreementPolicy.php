<?php

namespace App\Policies;

use App\Models\Agreement;
use App\Models\AgreementDocument;
use App\Models\User;

class AgreementPolicy
{
    /**
     * Determine whether the user can view any agreements.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Determine whether the user can view the specific agreement.
     * Admin, Humas, Legal, Direktur can view all agreements.
     * PIC Unit can only view agreements belonging to their department.
     */
    public function view(User $user, Agreement $agreement): bool
    {
        if (!$user->is_active) {
            return false;
        }

        if (in_array($user->role, ['admin', 'humas', 'legal', 'direktur', 'pimpinan'])) {
            return true;
        }

        if (in_array($user->role, ['pic', 'unit'])) {
            return $user->department_id !== null && (int) $user->department_id === (int) $agreement->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can create agreements.
     */
    public function create(User $user): bool
    {
        if (!$user->is_active) {
            return false;
        }

        return in_array($user->role, ['admin', 'humas', 'pic', 'unit']);
    }

    /**
     * Determine whether the user can update the agreement.
     */
    public function update(User $user, Agreement $agreement): bool
    {
        if (!$user->is_active) {
            return false;
        }

        return in_array($user->role, ['admin', 'humas']);
    }

    /**
     * Determine whether the user can delete the agreement.
     */
    public function delete(User $user, Agreement $agreement): bool
    {
        if (!$user->is_active) {
            return false;
        }

        return in_array($user->role, ['admin', 'humas']);
    }

    /**
     * Determine whether the user can download or preview documents for this agreement.
     */
    public function viewDocument(User $user, Agreement $agreement): bool
    {
        return $this->view($user, $agreement);
    }

    /**
     * Determine whether the user can upload a document to this agreement.
     */
    public function uploadDocument(User $user, Agreement $agreement, ?string $category = null): bool
    {
        if (!$user->is_active) {
            return false;
        }

        if (in_array($user->role, ['admin', 'humas'])) {
            return true;
        }

        if ($user->role === 'legal') {
            // Legal dapat mengunggah draf awal, draf akhir, dokumen TTD resmi (signed MoU), telaah hukum, atau dokumen lainnya
            return in_array($category, ['draft_awal', 'draft_akhir', 'signed_mou', 'lainnya', null]);
        }

        if (in_array($user->role, ['pic', 'unit'])) {
            // PIC unit terkait dapat mengunggah dokumen persyaratan, naskah TTD resmi unit, atau berkas pendukung
            return (int) $user->department_id === (int) $agreement->department_id
                && in_array($category, ['persyaratan', 'signed_mou', 'lainnya', null]);
        }

        return false;
    }

    /**
     * Determine whether the user can delete a document from this agreement.
     */
    public function deleteDocument(User $user, Agreement $agreement, AgreementDocument $document): bool
    {
        if (!$user->is_active) {
            return false;
        }

        // Tidak boleh menghapus dokumen jika MoU sudah selesai/aktif atau dibatalkan kecuali admin
        if ($agreement->status !== 'proses' && $user->role !== 'admin') {
            return false;
        }

        if (in_array($user->role, ['admin', 'humas'])) {
            return true;
        }

        // Pengunggah dokumen dapat menghapus dokumennya sendiri selagi status masih proses
        return (int) $document->uploaded_by_id === (int) $user->id;
    }

    /**
     * Determine whether the user can advance the agreement from its current stage.
     * PRD 5.2: Stages 1 & 2 -> Admin, Humas; Stages 3 & 4 -> Admin, Legal.
     */
    public function advance(User $user, Agreement $agreement): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (in_array($agreement->stage, ['1', '2'], true)) {
            return in_array($user->role, ['admin', 'humas'], true);
        }

        if (in_array($agreement->stage, ['3', '4'], true)) {
            return in_array($user->role, ['admin', 'legal'], true);
        }

        return false;
    }

    /**
     * Determine whether the user can rollback the agreement to the previous stage.
     * PRD 5.2: Admin/Pimpinan any stage; Humas (1,2,5); Legal (3,4).
     */
    public function rollback(User $user, Agreement $agreement): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (in_array($user->role, ['admin', 'pimpinan', 'direktur'], true)) {
            return true;
        }

        if ($user->role === 'humas') {
            return in_array($agreement->stage, ['1', '2', '5'], true);
        }

        if ($user->role === 'legal') {
            return in_array($agreement->stage, ['3', '4'], true);
        }

        return false;
    }

    /**
     * Determine whether the user can complete Stage 5 (signature approval).
     */
    public function complete(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas', 'pimpinan', 'direktur'], true);
    }

    /**
     * Determine whether the user can cancel an agreement.
     */
    public function cancel(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'pimpinan', 'direktur'], true);
    }

    /**
     * Determine whether the user can reopen a cancelled agreement.
     */
    public function reopen(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas', 'pimpinan', 'direktur'], true);
    }

    /**
     * Determine whether the user can toggle requirement checklist items.
     */
    public function toggleRequirement(User $user, Agreement $agreement): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (in_array($user->role, ['admin', 'humas', 'legal'], true)) {
            return true;
        }

        if (in_array($user->role, ['unit', 'pic'], true)) {
            return $user->department_id !== null && (int) $user->department_id === (int) $agreement->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can regenerate the external partner magic link.
     */
    public function manageMagicLink(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas'], true);
    }

    /**
     * Determine whether the user can bulk import agreements.
     */
    public function import(User $user): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas'], true);
    }

    /**
     * Determine whether the user can initiate an agreement renewal.
     */
    public function renew(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas'], true);
    }

    /**
     * Determine whether the user can create, update, or delete derivative PKS records.
     */
    public function managePks(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas', 'legal'], true);
    }

    /**
     * Determine whether the user can submit partnership evaluations.
     */
    public function manageEvaluation(User $user, Agreement $agreement): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if (in_array($user->role, ['admin', 'humas', 'pimpinan', 'direktur'], true)) {
            return true;
        }

        if (in_array($user->role, ['unit', 'pic'], true)) {
            return $user->department_id !== null && (int) $user->department_id === (int) $agreement->department_id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete partnership evaluations.
     */
    public function deleteEvaluation(User $user, Agreement $agreement): bool
    {
        return $user->is_active && in_array($user->role, ['admin', 'humas', 'pimpinan', 'direktur'], true);
    }
}
