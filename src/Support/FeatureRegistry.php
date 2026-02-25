<?php

namespace Codizium\Core\Support;

use Illuminate\Support\Str;

class FeatureRegistry
{
    private static ?array $definitionsCache = null;
    private static ?array $flatCache = null;

    public static function definitions(): array
    {
        if (self::$definitionsCache !== null) {
            return self::$definitionsCache;
        }

        $definitions = (array) config('coco.feature_registry', []);
        $normalized = [];

        foreach ($definitions as $featureKey => $featureConfig) {
            $featureName = static::normalizeKey((string) $featureKey);
            if ($featureName === '') {
                continue;
            }

            $featureData = is_array($featureConfig) ? $featureConfig : [];
            $subfeatures = (array) ($featureData['subfeatures'] ?? []);
            $normalizedSubfeatures = [];

            foreach ($subfeatures as $subKey => $subfeatureConfig) {
                $fullSubKey = static::normalizeKey($featureName.'.'.(string) $subKey);
                if ($fullSubKey === '' || !str_starts_with($fullSubKey, $featureName.'.')) {
                    continue;
                }

                $subfeatureName = substr($fullSubKey, strlen($featureName) + 1);
                if ($subfeatureName === '') {
                    continue;
                }

                $subData = is_array($subfeatureConfig) ? $subfeatureConfig : [];

                $normalizedSubfeatures[$subfeatureName] = [
                    'label' => (string) ($subData['label'] ?? static::labelFromKey($subfeatureName)),
                    'description' => (string) ($subData['description'] ?? ''),
                    'default' => static::toBool($subData['default'] ?? true),
                    'route_names' => static::normalizeRouteNames($subData['route_names'] ?? []),
                ];
            }

            $normalized[$featureName] = [
                'label' => (string) ($featureData['label'] ?? static::labelFromKey($featureName)),
                'description' => (string) ($featureData['description'] ?? ''),
                'icon' => (string) ($featureData['icon'] ?? ''),
                'default' => static::toBool($featureData['default'] ?? true),
                'route_names' => static::normalizeRouteNames($featureData['route_names'] ?? []),
                'subfeatures' => $normalizedSubfeatures,
            ];
        }

        self::$definitionsCache = $normalized;

        return self::$definitionsCache;
    }

    public static function flatten(): array
    {
        if (self::$flatCache !== null) {
            return self::$flatCache;
        }

        $flat = [];

        foreach (static::definitions() as $featureKey => $definition) {
            $flat[$featureKey] = [
                'type' => 'feature',
                'key' => $featureKey,
                'label' => (string) ($definition['label'] ?? static::labelFromKey($featureKey)),
                'description' => (string) ($definition['description'] ?? ''),
                'default' => static::toBool($definition['default'] ?? true),
                'route_names' => (array) ($definition['route_names'] ?? []),
                'parent' => null,
            ];

            $subfeatures = (array) ($definition['subfeatures'] ?? []);
            foreach ($subfeatures as $subKey => $subDefinition) {
                $fullKey = static::normalizeKey($featureKey.'.'.$subKey);
                if ($fullKey === '') {
                    continue;
                }

                $flat[$fullKey] = [
                    'type' => 'subfeature',
                    'key' => $fullKey,
                    'label' => (string) ($subDefinition['label'] ?? static::labelFromKey((string) $subKey)),
                    'description' => (string) ($subDefinition['description'] ?? ''),
                    'default' => static::toBool($subDefinition['default'] ?? true),
                    'route_names' => (array) ($subDefinition['route_names'] ?? []),
                    'parent' => $featureKey,
                ];
            }
        }

        self::$flatCache = $flat;

        return self::$flatCache;
    }

    public static function keys(): array
    {
        return array_keys(static::flatten());
    }

    public static function has(string $key): bool
    {
        $normalized = static::normalizeKey($key);
        if ($normalized === '') {
            return false;
        }

        return array_key_exists($normalized, static::flatten());
    }

    public static function parent(string $key): ?string
    {
        $normalized = static::normalizeKey($key);
        if ($normalized === '' || !str_contains($normalized, '.')) {
            return null;
        }

        $parent = explode('.', $normalized)[0] ?? null;
        if (!$parent || !array_key_exists($parent, static::definitions())) {
            return null;
        }

        return $parent;
    }

    public static function isSubfeature(string $key): bool
    {
        return static::parent($key) !== null;
    }

    public static function subfeatureKeys(string $featureKey): array
    {
        $feature = static::normalizeKey($featureKey);
        if ($feature === '' || !array_key_exists($feature, static::definitions())) {
            return [];
        }

        $subfeatures = array_keys((array) (static::definitions()[$feature]['subfeatures'] ?? []));

        return array_values(array_map(
            fn (string $sub): string => static::normalizeKey($feature.'.'.$sub),
            $subfeatures
        ));
    }

    public static function defaultValue(string $key, bool $fallback = false): bool
    {
        $normalized = static::normalizeKey($key);
        if ($normalized === '') {
            return $fallback;
        }

        $flat = static::flatten();
        if (!array_key_exists($normalized, $flat)) {
            return $fallback;
        }

        return static::toBool($flat[$normalized]['default'] ?? $fallback, $fallback);
    }

    public static function toBool(mixed $value, bool $default = false): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if ($value === null) {
            return $default;
        }

        if (is_int($value) || is_float($value)) {
            return (int) $value === 1;
        }

        if (is_string($value)) {
            $normalized = strtolower(trim($value));
            if ($normalized === '') {
                return $default;
            }

            if (in_array($normalized, ['1', 'true', 'yes', 'on', 'enabled', 'enable', 'active'], true)) {
                return true;
            }

            if (in_array($normalized, ['0', 'false', 'no', 'off', 'disabled', 'disable', 'inactive'], true)) {
                return false;
            }
        }

        return (bool) $value;
    }

    public static function normalizeKey(string $key): string
    {
        $normalized = strtolower(trim($key));
        if ($normalized === '') {
            return '';
        }

        $normalized = str_replace(['\\', '/'], '.', $normalized);
        $normalized = str_replace([' ', '-'], '_', $normalized);
        $normalized = preg_replace('/[^a-z0-9._]/', '', $normalized) ?? '';
        $normalized = preg_replace('/\.+/', '.', $normalized) ?? '';

        return trim($normalized, '.');
    }

    private static function normalizeRouteNames(mixed $value): array
    {
        $routes = is_array($value) ? $value : (array) $value;

        return array_values(
            array_filter(
                array_map(fn ($route): string => trim((string) $route), $routes),
                fn (string $route): bool => $route !== ''
            )
        );
    }

    private static function labelFromKey(string $key): string
    {
        return (string) Str::of($key)
            ->replace(['.', '_'], ' ')
            ->squish()
            ->title();
    }

    public static function forgetCache(): void
    {
        self::$definitionsCache = null;
        self::$flatCache = null;
    }
}
