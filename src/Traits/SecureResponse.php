<?php

namespace Codizium\Core\Traits;

use Codizium\Core\Helpers\CoreJsonResponse;
use Codizium\Core\Services\CSecure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

trait SecureResponse
{
    protected function secureResponse(mixed $data, string $userId): string
    {
        $payload = is_array($data) ? $data : ['data' => $data];

        return app(CSecure::class)->secureResponse($payload, $userId);
    }

    protected function secureSuccess(
        mixed $data = null,
        string $message = 'Operation completed successfully',
        int $statusCode = 200,
        string $userId,
        array $headers = []
    ): JsonResponse {
        $secure = app(CSecure::class);
        $payload = is_array($data) ? $data : ['data' => $data];
        $envelope = $secure->jsonEnvelope($payload, $userId, $message, $statusCode);

        return response()->json($envelope, $statusCode, array_merge([
            'X-CSecure' => '1',
        ], $headers));
    }

    protected function secureError(
        string $message = 'An error occurred',
        int $statusCode = 400,
        array $errors = [],
        string $userId,
        array $headers = []
    ): JsonResponse {
        $secure = app(CSecure::class);
        $envelope = [
            'success' => false,
            'message' => $message,
            'secure' => true,
            'status_code' => $statusCode,
            'payload' => $secure->secureResponse([
                'errors' => $errors,
                'status_code' => $statusCode,
            ], $userId),
        ];

        return response()->json($envelope, $statusCode, array_merge([
            'X-CSecure' => '1',
        ], $headers));
    }

    protected function wantsSecureResponse(?Request $request = null): bool
    {
        $request ??= request();

        return $request->boolean('secure');
    }

    protected function resolveSecureResponseUserId(?Request $request = null): ?string
    {
        $request ??= request();

        $userId = (string) ($request->query('secure_key') ?: $request->input('secure_key') ?: auth()->id() ?: '');

        return $userId !== '' ? $userId : null;
    }

    protected function respondWithSecurity(
        mixed $data = null,
        string $message = 'Operation completed successfully',
        int $statusCode = 200,
        ?Request $request = null,
        array $headers = []
    ): JsonResponse {
        $request ??= request();

        if (! $this->wantsSecureResponse($request)) {
            return $this->plainSuccessResponse($data, $message, $statusCode);
        }

        $userId = $this->resolveSecureResponseUserId($request);

        if ($userId === null) {
            return $this->plainErrorResponse(
                'A secure_key or authenticated user is required for secure response.',
                422,
                ['secure_key' => ['A secure key could not be resolved for this request.']]
            );
        }

        return $this->secureSuccess($data, $message, $statusCode, $userId, $headers);
    }

    protected function respondErrorWithSecurity(
        string $message = 'An error occurred',
        int $statusCode = 400,
        array $errors = [],
        ?Request $request = null,
        array $headers = []
    ): JsonResponse {
        $request ??= request();

        if (! $this->wantsSecureResponse($request)) {
            return $this->plainErrorResponse($message, $statusCode, $errors);
        }

        $userId = $this->resolveSecureResponseUserId($request);

        if ($userId === null) {
            return $this->plainErrorResponse(
                'A secure_key or authenticated user is required for secure response.',
                422,
                ['secure_key' => ['A secure key could not be resolved for this request.']]
            );
        }

        return $this->secureError($message, $statusCode, $errors, $userId, $headers);
    }

    protected function plainSuccessResponse(
        mixed $data = null,
        string $message = 'Operation completed successfully',
        int $statusCode = 200
    ): JsonResponse {
        if (property_exists($this, 'response') && $this->response instanceof CoreJsonResponse) {
            return $this->response->success($data, $message, $statusCode);
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $statusCode);
    }

    protected function plainErrorResponse(
        string $message = 'An error occurred',
        int $statusCode = 400,
        array $errors = []
    ): JsonResponse {
        if (property_exists($this, 'response') && $this->response instanceof CoreJsonResponse) {
            return $this->response->error($message, $statusCode, $errors);
        }

        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $statusCode);
    }
}
