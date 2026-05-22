<?php

namespace Codizium\Core\Middlewares;

use Closure;
use Codizium\Core\Services\CSecure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SecureJsonResponseMiddleware
{
    public function __construct(
        protected CSecure $secure
    ) {
    }

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! $request->boolean('secure')) {
            return $response;
        }

        if (! $response instanceof JsonResponse) {
            return $response;
        }

        $responseData = $response->getData(true);

        if (is_array($responseData) && ($responseData['secure'] ?? false) === true && isset($responseData['payload'])) {
            return $response;
        }

        $userId = (string) ($request->query('secure_key') ?: $request->input('secure_key') ?: $request->user()?->getAuthIdentifier() ?: '');

        if ($userId === '') {
            return response()->json([
                'success' => false,
                'message' => 'A secure_key or authenticated user is required for secure response.',
                'errors' => [
                    'secure_key' => ['A secure key could not be resolved for this request.'],
                ],
            ], 422);
        }

        $message = is_array($responseData) ? (string) ($responseData['message'] ?? 'Operation completed successfully') : 'Operation completed successfully';
        $statusCode = $response->getStatusCode();

        return response()->json(
            $this->secure->jsonEnvelope(is_array($responseData) ? $responseData : ['data' => $responseData], $userId, $message, $statusCode),
            $statusCode,
            array_merge($response->headers->allPreserveCaseWithoutCookies(), [
                'X-CSecure' => '1',
            ])
        );
    }
}
