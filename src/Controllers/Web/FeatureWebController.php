<?php

namespace Codizium\Core\Controllers\Web;

use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Models\Organization;
use Codizium\Core\Support\FeatureRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class FeatureWebController extends BaseController
{
    public function index(Request $request): View
    {
        $organization = $this->resolveOrganization($request);
        abort_if(!$organization, 404, 'Organization context is required.');

        if (!$this->canManageFeatures($request->user())) {
            abort(403, 'You are not allowed to manage organization features.');
        }

        $definitions = FeatureRegistry::definitions();
        $registeredKeys = FeatureRegistry::keys();
        $states = $organization->featureStates($registeredKeys);

        $items = collect($definitions)
            ->map(function (array $definition, string $featureKey) use ($organization, $states): array {
                $subfeatures = collect((array) ($definition['subfeatures'] ?? []))
                    ->map(function (array $subDefinition, string $subKey) use ($featureKey, $organization, $states): array {
                        $key = FeatureRegistry::normalizeKey($featureKey.'.'.$subKey);
                        $enabled = (bool) ($states[$key] ?? $organization->hasFeature($key));

                        return [
                            'key' => $key,
                            'label' => (string) ($subDefinition['label'] ?? $key),
                            'description' => (string) ($subDefinition['description'] ?? ''),
                            'enabled' => $enabled,
                            'default' => FeatureRegistry::toBool($subDefinition['default'] ?? true),
                            'route_names' => (array) ($subDefinition['route_names'] ?? []),
                        ];
                    })
                    ->values();

                $enabled = (bool) ($states[$featureKey] ?? $organization->hasFeature($featureKey));

                return [
                    'key' => $featureKey,
                    'label' => (string) ($definition['label'] ?? $featureKey),
                    'description' => (string) ($definition['description'] ?? ''),
                    'icon' => (string) ($definition['icon'] ?? 'ri-puzzle-line'),
                    'enabled' => $enabled,
                    'default' => FeatureRegistry::toBool($definition['default'] ?? true),
                    'subfeatures' => $subfeatures,
                    'route_names' => (array) ($definition['route_names'] ?? []),
                ];
            })
            ->values();

        return view('codizium-core::pages.core.features', [
            'organization' => $organization,
            'featureItems' => $items,
            'summary' => [
                'total_features' => $items->count(),
                'enabled_features' => $items->where('enabled', true)->count(),
                'total_subfeatures' => $items->sum(fn (array $item): int => (int) collect($item['subfeatures'])->count()),
                'enabled_subfeatures' => $items->sum(fn (array $item): int => (int) collect($item['subfeatures'])->where('enabled', true)->count()),
            ],
        ]);
    }

    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $organization = $this->resolveOrganization($request);
        if (!$organization) {
            return $this->webErrorResponse($request, 'Organization context is required.', 404);
        }

        if (!$this->canManageFeatures($request->user())) {
            return $this->webErrorResponse($request, 'You are not allowed to manage organization features.', 403);
        }

        $validated = $request->validate([
            'key' => ['required', 'string', 'max:150'],
            'enabled' => ['required', 'boolean'],
        ]);

        $key = FeatureRegistry::normalizeKey((string) ($validated['key'] ?? ''));
        if ($key === '' || !FeatureRegistry::has($key)) {
            return $this->webErrorResponse($request, 'Feature key is not registered.', 422);
        }

        $enabled = FeatureRegistry::toBool($validated['enabled'] ?? false);
        $flat = FeatureRegistry::flatten();
        $definition = (array) ($flat[$key] ?? []);
        $parentKey = FeatureRegistry::parent($key);
        $affected = [$key => $enabled];

        try {
            DB::transaction(function () use ($organization, $key, $enabled, $definition, $parentKey, &$affected): void {
                $description = (string) ($definition['description'] ?? '');
                $type = (string) ($definition['type'] ?? ($parentKey ? 'subfeature' : 'feature'));
                $organization->setFeatureValue($key, $enabled, $description ?: null, $type ?: null, [
                    'updated_from' => 'feature_toggle_ui',
                ]);

                if ($parentKey && $enabled && !$organization->hasFeature($parentKey)) {
                    $parentDefinition = (array) (FeatureRegistry::flatten()[$parentKey] ?? []);
                    $organization->setFeatureValue(
                        $parentKey,
                        true,
                        (string) ($parentDefinition['description'] ?? null),
                        'feature',
                        ['updated_from' => 'feature_toggle_ui']
                    );
                    $affected[$parentKey] = true;
                }

                if (!$parentKey && !$enabled) {
                    $children = FeatureRegistry::subfeatureKeys($key);
                    foreach ($children as $childKey) {
                        $childDefinition = (array) (FeatureRegistry::flatten()[$childKey] ?? []);
                        $organization->setFeatureValue(
                            $childKey,
                            false,
                            (string) ($childDefinition['description'] ?? null),
                            'subfeature',
                            ['updated_from' => 'feature_toggle_ui']
                        );
                        $affected[$childKey] = false;
                    }
                }
            });

            $organization->flushFeatureCache();

            $states = [];
            foreach (array_keys($affected) as $stateKey) {
                $states[$stateKey] = $organization->hasFeature($stateKey);
            }
            \Cache::forget("coco_core_side_menu");

            return $this->webSuccessResponse($request, 'Feature updated successfully.', [
                'key' => $key,
                'enabled' => $enabled,
                'affected' => $affected,
                'states' => $states,
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to toggle organization feature', [
                'organization_id' => (string) $organization->id,
                'key' => $key,
                'enabled' => $enabled,
                'error' => $e->getMessage(),
            ]);

            return $this->webErrorResponse($request, 'Failed to update feature: '.$e->getMessage(), 422);
        }
    }

    private function resolveOrganization(Request $request): ?Organization
    {
        $organization = $request->attributes->get('organization');
        if ($organization instanceof Organization) {
            return $organization;
        }

        if (function_exists('organization')) {
            $resolved = organization();
            if ($resolved instanceof Organization) {
                return $resolved;
            }
        }

        $organizationId = $request->user()?->organization_id ?? $request->user()?->member?->organization_id;
        if ($organizationId) {
            return Organization::query()->find($organizationId);
        }

        return null;
    }

    private function canManageFeatures($user): bool
    {
        return (bool) (
            $user
            && method_exists($user, 'hasAnyRole')
            && $user->hasAnyRole(['super-admin', 'organization-admin', 'admin'])
        );
    }

    private function webSuccessResponse(Request $request, string $message, array $data = []): JsonResponse|RedirectResponse
    {
        if ($this->expectsJson($request)) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'data' => $data,
            ]);
        }

        return back()->with('status', $message);
    }

    private function webErrorResponse(Request $request, string $message, int $status): JsonResponse|RedirectResponse
    {
        if ($this->expectsJson($request)) {
            return response()->json([
                'status' => 'error',
                'message' => $message,
            ], $status);
        }

        return back()->withErrors(['feature' => $message])->withInput();
    }

    private function expectsJson(Request $request): bool
    {
        return $request->expectsJson() || $request->ajax();
    }
}
