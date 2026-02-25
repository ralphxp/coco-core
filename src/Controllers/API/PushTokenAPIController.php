<?php

namespace Codizium\Core\Controllers\API;

use App\Models\PushDeviceToken;
use App\Models\User;
use Codizium\Core\Controllers\BaseController;
use Codizium\Core\Helpers\CoreJsonResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PushTokenAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => 'required|string|max:255',
            'platform' => 'required|string|max:30',
            'device_id' => 'nullable|string|max:255',
            'metadata' => 'nullable|array',
            'user_id' => 'nullable|uuid',
        ]);

        $user = $request->user();

        if (!$user && !empty($data['user_id'])) {
            $user = User::find($data['user_id']);
        }

        if (!$user) {
            return $this->response->error('Unauthorized', 401, 'UNAUTHORIZED');
        }

        $token = PushDeviceToken::updateOrCreate(
            ['token' => $data['token']],
            [
                'user_id' => $user->id,
                'platform' => $data['platform'],
                'device_id' => $data['device_id'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'last_seen_at' => now(),
            ]
        );

        return $this->response->success($token, 'Push token registered');
    }
}
