<?php
namespace Codizium\Core\Traits;

use Codizium\Core\Support\FeatureRegistry;

trait HasFeatures
{
    protected ?array $resolvedFeatureValues = null;

    public function features()
    {
        return $this->morphMany(\Codizium\Core\Models\Feature::class, 'model');
    }

    public function getFeatures()
    {
        return $this->features()->latest()->get();
    }

    public function getFeature(string $name)
    {
        $name = FeatureRegistry::normalizeKey($name);
        if ($name === '') {
            return null;
        }

        return $this->features()->latest()->where('name', $name)->first();
    }

    public function addFeature(array $data)
    {
        $name = FeatureRegistry::normalizeKey((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Feature name is required.');
        }

        $feature = $this->features()->updateOrCreate(
            ['name' => $name],
            [
                'value' => FeatureRegistry::toBool($data['value'] ?? false),
                'description' => $data['description'] ?? null,
                'type' => $data['type'] ?? null,
                'metadata' => $data['metadata'] ?? null,
            ]
        );

        $this->flushFeatureCache();

        return $feature;
    }

    public function deleteFeature(string $featureId, bool $force = false)
    {
        $feature = $this->features()->where('id', $featureId)->first();

        if ($feature) {
            if ($force) {
                $deleted = $feature->forceDelete();
                $this->flushFeatureCache();
                return $deleted;
            } else {
                $deleted = $feature->delete();
                $this->flushFeatureCache();
                return $deleted;
            }
        }

        return false;
    }

    public function getFeatureValue(string $name, $default = null)
    {
        $name = FeatureRegistry::normalizeKey($name);
        if ($name === '') {
            return $default;
        }

        $feature = $this->getFeature($name);
        if ($feature) {
            return $feature->value;
        }

        if (FeatureRegistry::has($name)) {
            return FeatureRegistry::defaultValue($name, (bool) $default);
        }

        return $default;
    }

    public function setFeatureValue(string $name, $value, $description = null, $type = null, $metadata = null)
    {
        $name = FeatureRegistry::normalizeKey($name);
        if ($name === '') {
            throw new \InvalidArgumentException('Feature name is required.');
        }

        $feature = $this->getFeature($name);
        $normalizedValue = FeatureRegistry::toBool($value);

        if ($feature) {
            $feature->value = $normalizedValue;
            if ($description !== null) {
                $feature->description = $description;
            }
            if ($type !== null) {
                $feature->type = $type;
            }
            if (!empty($metadata)) {
                $feature->metadata = $metadata;
            }
            $feature->save();
        } else {
            $this->addFeature([
                'name' => $name,
                'value' => $normalizedValue,
                'description' => $description,
                'type' => $type,
                'metadata' => $metadata
            ]);
        }

        $this->flushFeatureCache();
    }

    public function hasFeature(string $name): bool
    {
        $name = FeatureRegistry::normalizeKey($name);
        if ($name === '') {
            return false;
        }

        $parent = FeatureRegistry::parent($name);
        if ($parent && !$this->hasFeature($parent)) {
            return false;
        }

        $values = $this->resolvedFeatureValues();
        if (array_key_exists($name, $values)) {
            return FeatureRegistry::toBool($values[$name]);
        }

        if (FeatureRegistry::has($name)) {
            return FeatureRegistry::defaultValue($name, false);
        }

        return false;
    }

    public function featureStates(array $keys = []): array
    {
        $featureKeys = !empty($keys) ? $keys : FeatureRegistry::keys();

        $states = [];
        foreach ($featureKeys as $key) {
            $normalized = FeatureRegistry::normalizeKey((string) $key);
            if ($normalized === '') {
                continue;
            }

            $states[$normalized] = $this->hasFeature($normalized);
        }

        return $states;
    }

    public function flushFeatureCache(): void
    {
        $this->resolvedFeatureValues = null;
        $this->unsetRelation('features');

        // Bust the persistent cache if this model has an id
        if (isset($this->id)) {
            \Illuminate\Support\Facades\Cache::forget("org_features_{$this->id}");
        }
    }

    protected function resolvedFeatureValues(bool $refresh = false): array
    {
        $cacheKey = "org_features_{$this->id}";

        if ($refresh) {
            $this->resolvedFeatureValues = null;
            \Illuminate\Support\Facades\Cache::forget($cacheKey);
        }

        if ($this->resolvedFeatureValues !== null) {
            return $this->resolvedFeatureValues;
        }

        $this->resolvedFeatureValues = \Illuminate\Support\Facades\Cache::remember(
            $cacheKey,
            now()->addMinutes(5),
            function () {
                $resolved = [];

                $rows = $this->features()
                    ->latest()
                    ->get(['name', 'value']);

                foreach ($rows as $row) {
                    $key = FeatureRegistry::normalizeKey((string) $row->name);
                    if ($key === '' || array_key_exists($key, $resolved)) {
                        continue;
                    }

                    $resolved[$key] = FeatureRegistry::toBool($row->value);
                }

                return $resolved;
            }
        );

        return $this->resolvedFeatureValues;
    }
}

