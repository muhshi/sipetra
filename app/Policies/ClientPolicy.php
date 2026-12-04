<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Passport\Client;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ClientPolicy
{
    use HandlesAuthorization;

    public function before(AuthUser $authUser, string $ability): ?bool
    {
        if (method_exists($authUser, 'hasRole') && $authUser->hasRole('super_admin')) {
            return true;
        }

        if (method_exists($authUser, 'hasRole') && $authUser->hasRole('admin')) {
            return true;
        }

        return null;
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PassportClient') || $authUser->can('ViewAny:Client');
    }

    public function view(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('View:PassportClient') || $authUser->can('View:Client');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PassportClient') || $authUser->can('Create:Client');
    }

    public function update(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('Update:PassportClient') || $authUser->can('Update:Client');
    }

    public function delete(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('Delete:PassportClient') || $authUser->can('Delete:Client');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PassportClient') || $authUser->can('DeleteAny:Client');
    }

    public function restore(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('Restore:PassportClient') || $authUser->can('Restore:Client');
    }

    public function forceDelete(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('ForceDelete:PassportClient') || $authUser->can('ForceDelete:Client');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PassportClient') || $authUser->can('ForceDeleteAny:Client');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PassportClient') || $authUser->can('RestoreAny:Client');
    }

    public function replicate(AuthUser $authUser, Client $client): bool
    {
        return $authUser->can('Replicate:PassportClient') || $authUser->can('Replicate:Client');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PassportClient') || $authUser->can('Reorder:Client');
    }
}
