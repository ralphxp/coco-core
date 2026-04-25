<?php

namespace Codizium\Core\Traits;

use Codizium\Core\Models\Organization;
use Illuminate\Support\Facades\Cache;

trait Cacheable
{
    protected static function bootCacheable()
    {
        static::saved(function ($model) {
            $model->flushModelCache();
        });

        static::deleted(function ($model) {
            $model->flushModelCache();
        });
    }

    /**
     * Flush all cache related to this model and organization
     */
    public function flushModelCache(): void
    {
        $orgId = $this->organization_id 
            ?? (app()->bound(Organization::class) ? app(Organization::class)->id : 'global');
        
        $tags = [
            'org_' . $orgId,
            strtolower(class_basename($this)) . '_' . $orgId
        ];

        // If using a cache driver that supports tags (Redis, Memcached)
        if (config('cache.default') !== 'file' && config('cache.default') !== 'database') {
            Cache::tags($tags)->flush();
        } else {
            // Fallback for file/database drivers: manually clear key patterns or just global org key
            Cache::forget('org_data_' . $orgId);
        }
        
        // Specific feature cache from our audit fix
        if (method_exists($this, 'flushFeatureCache')) {
            $this->flushFeatureCache();
        }
    }

    /**
     * Remember a query or data block
     */
    public static function remember(string $key, \Closure $callback, int $ttl = 3600)
    {
        $orgId = app()->bound(Organization::class) ? app(Organization::class)->id : 'global';
        $fullKey = "org_{$orgId}:" . strtolower(class_basename(static::class)) . ":{$key}";

        if (config('cache.default') !== 'file' && config('cache.default') !== 'database') {
            return Cache::tags(['org_' . $orgId, strtolower(class_basename(static::class)) . '_' . $orgId])
                ->remember($fullKey, $ttl, $callback);
        }

        return Cache::remember($fullKey, $ttl, $callback);
    }
}
