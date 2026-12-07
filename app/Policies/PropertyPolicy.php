<?php

namespace App\Policies;

use App\Models\Property;
use App\Models\User;

class PropertyPolicy
{
    /**
     * Landlords and agents can access their property-management list.
     */
    public function viewAny(User $user): bool
    {
        return $user->status === 'active'
            && in_array($user->role, ['landlord', 'agent'], true);
    }

    /**
     * Only the actual landlord or the assigned agent can view a property.
     */
    public function view(User $user, Property $property): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $this->isOwner($user, $property)
            || $this->isAssignedAgent($user, $property);
    }

    /**
     * Under the draft-first workflow, only landlords create properties.
     */
    public function create(User $user): bool
    {
        return $user->status === 'active'
            && $user->role === 'landlord';
    }

    /**
     * The landlord owner and assigned agent can update the property.
     */
    public function update(User $user, Property $property): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $this->isOwner($user, $property)
            || $this->isAssignedAgent($user, $property);
    }

    /**
     * Only the actual landlord owner can delete the property.
     */
    public function delete(User $user, Property $property): bool
    {
        return $user->status === 'active'
            && $this->isOwner($user, $property);
    }

    /**
     * Only the landlord owner can assign an active agent.
     */
    public function manageAgentAssignment(
        User $user,
        Property $property
    ): bool {
        return $user->status === 'active'
            && $this->isOwner($user, $property);
    }

    public function assignAgent(
        User $user,
        Property $property,
        User $agent
    ): bool {
        return $user->status === 'active'
            && $this->isOwner($user, $property)
            && $agent->role === 'agent'
            && $agent->status === 'active';
    }

    /**
     * Only the active landlord who owns the property may remove its agent.
     */
    public function unassignAgent(User $user, Property $property): bool
    {
        return $user->status === 'active'
            && $this->isOwner($user, $property);
    }
    private function isOwner(User $user, Property $property): bool
    {
        return $user->role === 'landlord'
            && (int) $property->owner_id === (int) $user->id;
    }

    private function isAssignedAgent(User $user, Property $property): bool
    {
        return $user->role === 'agent'
            && $property->agent_id !== null
            && (int) $property->agent_id === (int) $user->id;
    }
}