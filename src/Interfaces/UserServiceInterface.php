<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Models\Member;
use Illuminate\Support\Collection;

/**
 * User Service Interface for dependency injection
 * 
 * Defines the contract for user-related operations in the coco-core module.
 * Provides methods for user management, authentication, and profile operations.
 */
interface UserServiceInterface
{
    /**
     * Create a new user/member
     * 
     * @param array $data User data
     * @param bool $isAdmin Whether the user is an admin
     * @return Member
     * @throws \Exception If user creation fails
     */
    public function create(array $data, bool $isAdmin = false): Member;

    /**
     * Update existing user
     * 
     * @param string $id User ID
     * @param array $data Updated user data
     * @return Member
     * @throws \Exception If user not found or update fails
     */
    public function update(string $id, array $data): Member;

    /**
     * Delete user
     * 
     * @param string $id User ID
     * @return bool
     * @throws \Exception If user not found or deletion fails
     */
    public function delete(string $id): bool;

    /**
     * Find user by ID
     * 
     * @param string $id User ID
     * @return Member|null
     */
    public function find(string $id): ?Member;

    /**
     * Find user by email
     * 
     * @param string $email User email
     * @return Member|null
     */
    public function findByEmail(string $email): ?Member;

    /**
     * Get all users with optional filtering
     * 
     * @param array $filters Filter criteria
     * @param int $perPage Number of results per page
     * @return Collection
     */
    public function all(array $filters = [], int $perPage = 50): Collection;

    /**
     * Search users by criteria
     * 
     * @param string $column Column to search
     * @param mixed $value Search value
     * @param string $operator Comparison operator
     * @return Collection
     */
    public function search(string $column, mixed $value, string $operator = '='): Collection;

    /**
     * Assign role to user
     * 
     * @param string $userId User ID
     * @param string $role Role name
     * @return bool
     * @throws \Exception If user or role not found
     */
    public function assignRole(string $userId, string $role): bool;

    /**
     * Remove role from user
     * 
     * @param string $userId User ID
     * @param string $role Role name
     * @return bool
     * @throws \Exception If user or role not found
     */
    public function removeRole(string $userId, string $role): bool;

    /**
     * Get user roles
     * 
     * @param string $userId User ID
     * @return Collection
     */
    public function getRoles(string $userId): Collection;

    /**
     * Verify user password
     * 
     * @param string $email User email
     * @param string $password Plain text password
     * @return bool
     */
    public function verifyPassword(string $email, string $password): bool;

    /**
     * Change user password
     * 
     * @param string $userId User ID
     * @param string $newPassword New password
     * @return bool
     * @throws \Exception If user not found or update fails
     */
    public function changePassword(string $userId, string $newPassword): bool;

    /**
     * Get users by organization
     * 
     * @param string $organizationId Organization ID
     * @return Collection
     */
    public function getByOrganization(string $organizationId): Collection;

    /**
     * Activate user account
     * 
     * @param string $userId User ID
     * @return bool
     * @throws \Exception If user not found
     */
    public function activate(string $userId): bool;

    /**
     * Deactivate user account
     * 
     * @param string $userId User ID
     * @return bool
     * @throws \Exception If user not found
     */
    public function deactivate(string $userId): bool;

    /**
     * Check if user is verified (KYC)
     * 
     * @param string $userId User ID
     * @return bool
     */
    public function isVerified(string $userId): bool;

    /**
     * Verify user account (KYC)
     * 
     * @param string $userId User ID
     * @return bool
     * @throws \Exception If user not found or KYC verification fails
     */
    public function verifyUser(string $userId): bool;
}