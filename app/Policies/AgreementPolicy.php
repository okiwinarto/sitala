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
            // Legal dapat mengunggah draf awal, draf akhir, telaah hukum, atau dokumen lainnya
            return in_array($category, ['draft_awal', 'draft_akhir', 'lainnya', null]);
        }

        if (in_array($user->role, ['pic', 'unit'])) {
            // PIC unit terkait dapat mengunggah dokumen persyaratan untuk unitnya
            return (int) $user->department_id === (int) $agreement->department_id
                && in_array($category, ['persyaratan', 'lainnya', null]);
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
}
