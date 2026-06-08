<?php

namespace App\Policies;

use App\Models\Collection;
use App\Models\User;

class CollectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->roleIn($user, ['owner', 'admin', 'staff', 'viewer']);
    }

    public function view(User $user, Collection $collection): bool
    {
        return $this->roleIn($user, ['owner', 'admin', 'staff', 'viewer']);
    }

    public function create(User $user): bool
    {
        return $this->roleIn($user, ['owner', 'admin', 'staff']);
    }

    public function update(User $user, Collection $collection): bool
    {
        return $this->roleIn($user, ['owner', 'admin', 'staff']);
    }

    public function delete(User $user, Collection $collection): bool
    {
        return $this->roleIn($user, ['owner', 'admin']);
    }

    private function roleIn(User $user, array $roles): bool
    {
        $store = app()->bound('current.store') ? app('current.store') : null;
        if (! $store) {
            return false;
        }

        $pivot = $user->stores()->where('stores.id', $store->id)->first()?->pivot;

        return $pivot && in_array($pivot->role, $roles, true);
    }
}
