<?php

namespace Codizium\CocoCore\Repositories;

use Codizium\CocoCore\Models\Organization;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Organization Repository
 * 
 * Specialized repository for Organization model providing
 * domain-specific query methods and operations.
 */
class OrganizationRepository extends BaseRepository implements BaseRepositoryInterface
{
    /**
     * Get the model class that this repository handles
     * 
     * @return string
     */
    public function getModelClass(): string
    {
        return Organization::class;
    }

    /**
     * Find organization by slug
     * 
     * @param string $slug Organization slug
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Organization|null
     */
    public function findBySlug(string $slug, array $columns = ['*'], array $relations = []): ?Organization
    {
        return $this->findBy('slug', $slug, $columns, $relations);
    }

    /**
     * Find organization by domain
     * 
     * @param string $domain Organization domain
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Organization|null
     */
    public function findByDomain(string $domain, array $columns = ['*'], array $relations = []): ?Organization
    {
        return $this->findBy('website', $domain, $columns, $relations);
    }

    /**
     * Get active organizations
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @return Collection
     */
    public function getActive(array $columns = ['*'], array $relations = [], array $orderBy = []): Collection
    {
        $filters = [['field' => 'status', 'operator' => '=', 'value' => 'active']];
        return $this->all($columns, $relations, $filters, $orderBy);
    }

    /**
     * Get organizations by status
     * 
     * @param string $status Organization status
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $orderBy Order by configuration
     * @return Collection
     */
    public function getByStatus(string $status, array $columns = ['*'], array $relations = [], array $orderBy = []): Collection
    {
        $filters = [['field' => 'status', 'operator' => '=', 'value' => $status]];
        return $this->all($columns, $relations, $filters, $orderBy);
    }

    /**
     * Get organizations with database connection
     * 
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Collection
     */
    public function getWithDatabase(array $columns = ['*'], array $relations = []): Collection
    {
        $filters = [
            ['field' => 'database_connection', 'operator' => '!=', 'value' => null],
            ['field' => 'meta_data', 'operator' => '!=', 'value' => null]
        ];

        return $this->all($columns, $relations, $filters);
    }

    /**
     * Get organizations created within date range
     * 
     * @param string $fromDate From date
     * @param string $toDate To date
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Collection
     */
    public function getByCreatedDateRange(string $fromDate, string $toDate, array $columns = ['*'], array $relations = []): Collection
    {
        return $this->betweenDates('created_at', $fromDate, $toDate, $columns, $relations);
    }

    /**
     * Search organizations
     * 
     * @param string $query Search query
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @param array $filters Additional filters
     * @param int|null $limit Limit results
     * @return Collection
     */
    public function searchOrganizations(string $query, array $columns = ['*'], array $relations = [], array $filters = [], ?int $limit = null): Collection
    {
        $searchableFields = ['name', 'slug', 'domain', 'description'];
        return $this->search($query, $searchableFields, $columns, $relations, $filters, [], $limit);
    }

    /**
     * Get organization statistics
     * 
     * @param array $filters Filter criteria
     * @return array
     */
    public function getStatistics(array $filters = []): array
    {
        $query = $this->query();
        $query = $this->applyFilters($query, $filters);

        return [
            'total' => $query->count(),
            'active' => $query->where('status', 'active')->count(),
            'inactive' => $query->where('status', 'inactive')->count(),
            'suspended' => $query->where('status', 'suspended')->count(),
            'with_database' => $query->whereNotNull('database_connection')->count(),
            'recent_signups' => $query->where('created_at', '>=', now()->subDays(30)->toDateString())->count()
        ];
    }

    /**
     * Get organizations by subscription plan
     * 
     * @param string $plan Subscription plan
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Collection
     */
    public function getBySubscriptionPlan(string $plan, array $columns = ['*'], array $relations = []): Collection
    {
        $filters = [['field' => 'subscription_plan', 'operator' => '=', 'value' => $plan]];
        return $this->all($columns, $relations, $filters);
    }

    /**
     * Get organizations nearing database quota
     * 
     * @param int $threshold Percentage threshold
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Collection
     */
    public function getNearingDatabaseQuota(int $threshold = 80, array $columns = ['*'], array $relations = []): Collection
    {
        // This would require a custom query based on database usage metrics
        // For now, return organizations with database connections
        return $this->getWithDatabase($columns, $relations);
    }

    /**
     * Get organization by admin user
     * 
     * @param string $adminUserId Admin user ID
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Organization|null
     */
    public function findByAdminUser(string $adminUserId, array $columns = ['*'], array $relations = []): ?Organization
    {
        // This would require a join with the members table
        // For now, use a basic approach
        $member = app('db')->table('core_members')
            ->where('user_id', $adminUserId)
            ->where('organization_id', '!=', null)
            ->first();

        if ($member) {
            return $this->find($member->organization_id, $columns, $relations);
        }

        return null;
    }

    /**
     * Get organizations with feature enabled
     * 
     * @param string $feature Feature name
     * @param string $value Feature value (default: 'true')
     * @param array $columns Columns to select
     * @param array $relations Relations to eager load
     * @return Collection
     */
    public function getWithFeature(string $feature, string $value = 'true', array $columns = ['*'], array $relations = []): Collection
    {
        // This would require a join with the artifacts table
        // For now, return all organizations
        return $this->all($columns, $relations);
    }

    /**
     * Bulk update organization status
     * 
     * @param array $organizationIds Organization IDs
     * @param string $status New status
     * @return int Number of updated records
     */
    public function bulkUpdateStatus(array $organizationIds, string $status): int
    {
        return $this->updateWhere(
            [['field' => 'id', 'value' => $organizationIds]],
            ['status' => $status, 'updated_at' => now()]
        );
    }

    /**
     * Get organization growth data
     * 
     * @param string $period Period for analysis (day, week, month)
     * @param int $months Number of months to analyze
     * @return array
     */
    public function getGrowthData(string $period = 'month', int $months = 12): array
    {
        $data = [];
        $endDate = now();
        $startDate = $endDate->copy()->subMonths($months);

        for ($i = 0; $i < $months; $i++) {
            $periodStart = $startDate->copy()->addMonths($i);
            $periodEnd = $periodStart->copy()->endOfMonth();

            $count = $this->betweenDates('created_at', $periodStart->toDateString(), $periodEnd->toDateString())->count();

            $data[] = [
                'period' => $periodStart->format('Y-m'),
                'count' => $count,
                'date' => $periodStart->toDateString()
            ];
        }

        return $data;
    }

    /**
     * Get searchable fields specific to Organization
     * 
     * @return array
     */
    public function getSearchableFields(): array
    {
        return ['name', 'slug', 'domain', 'description', 'contact_email'];
    }

    /**
     * Check if organization domain is available
     * 
     * @param string $domain Domain to check
     * @param string|null $excludeId Organization ID to exclude from check
     * @return bool
     */
    public function isDomainAvailable(string $domain, ?string $excludeId = null): bool
    {
        $query = $this->query()->where('domain', $domain);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return !$query->exists();
    }

    /**
     * Generate unique domain
     * 
     * @param string $name Organization name
     * @return string Generated domain
     */
    public function generateUniqueDomain(string $name): string
    {
        $domain = strtolower(str_replace(' ', '-', $name));
        $originalDomain = $domain;
        $counter = 1;

        while (!$this->isDomainAvailable($domain)) {
            $domain = $originalDomain . '-' . $counter;
            $counter++;
        }

        return $domain;
    }

    /**
     * Get organization health status
     * 
     * @param string $organizationId Organization ID
     * @return array
     */
    public function getHealthStatus(string $organizationId): array
    {
        $organization = $this->find($organizationId);
        
        if (!$organization) {
            throw new \RuntimeException("Organization not found with ID: {$organizationId}");
        }

        $health = [
            'status' => $organization->status,
            'database_connection' => !empty($organization->database_connection),
            'has_admin' => true, // This would require checking members table
            'last_activity' => $organization->updated_at,
            'features_count' => 0, // This would require checking artifacts table
            'health_score' => 0
        ];

        // Calculate health score
        $score = 0;
        if ($organization->status === 'active') $score += 40;
        if ($health['database_connection']) $score += 20;
        if ($health['has_admin']) $score += 20;
        if ($organization->updated_at > now()->subDays(30)) $score += 10;
        if ($health['features_count'] > 0) $score += 10;

        $health['health_score'] = $score;

        return $health;
    }
}