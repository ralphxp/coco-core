<?php

namespace Codizium\CocoCore\Interfaces;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Support\Collection;

/**
 * Organization Service Interface for dependency injection
 * 
 * Defines the contract for organization-related operations in the coco-core module.
 * Provides methods for organization management, database setup, and tenant operations.
 */
interface OrganizationServiceInterface
{
    /**
     * Create a new organization
     * 
     * @param array $data Organization data including admin details
     * @return Organization
     * @throws \Exception If organization creation fails
     */
    public function create(array $data): Organization;

    /**
     * Update existing organization
     * 
     * @param string $id Organization ID
     * @param array $data Updated organization data
     * @return Organization
     * @throws \Exception If organization not found or update fails
     */
    public function update(string $id, array $data): Organization;

    /**
     * Delete organization
     * 
     * @param string $id Organization ID
     * @return bool
     * @throws \Exception If organization not found or deletion fails
     */
    public function delete(string $id): bool;

    /**
     * Find organization by ID
     * 
     * @param string $id Organization ID
     * @return Organization|null
     */
    public function find(string $id): ?Organization;

    /**
     * Find organization by slug
     * 
     * @param string $slug Organization slug
     * @return Organization|null
     */
    public function findBySlug(string $slug): ?Organization;

    /**
     * Get all organizations with optional filtering
     * 
     * @param array $filters Filter criteria
     * @param int $perPage Number of results per page
     * @return Collection
     */
    public function all(array $filters = [], int $perPage = 50): Collection;

    /**
     * Search organizations by criteria
     * 
     * @param string $column Column to search
     * @param mixed $value Search value
     * @param string $operator Comparison operator
     * @return Collection
     */
    public function search(string $column, mixed $value, string $operator = '='): Collection;

    /**
     * Set up database for organization (tenant database)
     * 
     * @param string $databaseName Database name
     * @return bool
     * @throws \Exception If database setup fails
     */
    public function setupDatabase(string $databaseName): bool;

    /**
     * Switch to organization database
     * 
     * @param string $database Database name
     * @param string $connection Connection name
     * @return bool
     * @throws \Exception If database switch fails
     */
    public function switchDatabase(string $database, string $connection = 'multi_tenancy'): bool;

    /**
     * Set current database for organization
     * 
     * @param string $name Database name
     * @return bool
     */
    public function setDatabase(string $name): bool;

    /**
     * Verify tenant database exists
     * 
     * @param string $database Database name
     * @return bool
     */
    public function verifyTenantDatabase(string $database): bool;

    /**
     * Run migrations for organization database
     * 
     * @param string $database Database name
     * @return void
     * @throws \Exception If migration fails
     */
    public function runMigrations(string $database): void;

    /**
     * Activate organization
     * 
     * @param string $id Organization ID
     * @return bool
     * @throws \Exception If organization not found
     */
    public function activate(string $id): bool;

    /**
     * Deactivate organization
     * 
     * @param string $id Organization ID
     * @return bool
     * @throws \Exception If organization not found
     */
    public function deactivate(string $id): bool;

    /**
     * Get organization statistics
     * 
     * @param string $id Organization ID
     * @return array
     * @throws \Exception If organization not found
     */
    public function getStatistics(string $id): array;

    /**
     * Set feature value for organization
     * 
     * @param string $id Organization ID
     * @param string $feature Feature name
     * @param string $value Feature value
     * @return bool
     * @throws \Exception If organization not found
     */
    public function setFeatureValue(string $id, string $feature, string $value): bool;

    /**
     * Get feature value for organization
     * 
     * @param string $id Organization ID
     * @param string $feature Feature name
     * @return string|null
     * @throws \Exception If organization not found
     */
    public function getFeatureValue(string $id, string $feature): ?string;

    /**
     * Add artifact to organization
     * 
     * @param string $id Organization ID
     * @param array $artifact Artifact data
     * @return bool
     * @throws \Exception If organization not found
     */
    public function addArtifact(string $id, array $artifact): bool;

    /**
     * Get organization artifacts
     * 
     * @param string $id Organization ID
     * @return Collection
     * @throws \Exception If organization not found
     */
    public function getArtifacts(string $id): Collection;

    /**
     * Check if organization has feature enabled
     * 
     * @param string $id Organization ID
     * @param string $feature Feature name
     * @return bool
     * @throws \Exception If organization not found
     */
    public function hasFeature(string $id, string $feature): bool;

    /**
     * Get organization settings
     * 
     * @param string $id Organization ID
     * @return array
     * @throws \Exception If organization not found
     */
    public function getSettings(string $id): array;

    /**
     * Update organization settings
     * 
     * @param string $id Organization ID
     * @param array $settings Settings data
     * @return bool
     * @throws \Exception If organization not found or update fails
     */
    public function updateSettings(string $id, array $settings): bool;
}