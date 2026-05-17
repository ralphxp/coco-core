<?php

namespace Codizium\Core\Helpers;

use Codizium\Core\Enums\ResponseStatus;
use Codizium\Core\Exceptions\BaseException;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * CoreJsonResponse - Robust helper class for secure JSON response generation
 * 
 * This class provides centralized error handling, standardized HTTP status mapping,
 * security headers integration, and compatibility with authentication/authorization
 * workflows, payload encryption requirements, and API versioning standards.
 */
class CoreJsonResponse
{
    /**
     * Default API version
     */
    protected string $apiVersion;

    /**
     * Request instance for context
     */
    protected ?Request $request;

    /**
     * Current authenticated user
     */
    protected mixed $currentUser;

    /**
     * Response metadata
     */
    protected array $meta = [];

    /**
     * Security headers configuration
     */
    protected array $securityHeaders = [];

    /**
     * Constructor
     * 
     * @param string|null $apiVersion API version override
     * @param Request|null $request Current request instance
     */
    public function __construct(?string $apiVersion = null, ?Request $request = null)
    {
        $this->apiVersion = $apiVersion ?? config('coco.api_version', 'v1');
        $this->request = $request;
        $this->currentUser = Auth::user();
        $this->initializeSecurityHeaders();
        $this->initializeMeta();
    }

    /**
     * Initialize security headers from configuration
     */
    protected function initializeSecurityHeaders(): void
    {
        $this->securityHeaders = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-XSS-Protection' => '1; mode=block',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => config('coco.permissions_policy', 'geolocation=(), microphone=(), camera=()'),
            'Cross-Origin-Embedder-Policy' => 'require-corp',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
        ];

        // Content Security Policy from config
        $csp = config('coco.csp', "default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data:; connect-src 'self'");
        $this->securityHeaders['Content-Security-Policy'] = $csp;
    }

    /**
     * Initialize response metadata
     */
    protected function initializeMeta(): void
    {
        $this->meta = [
            'api_version' => $this->apiVersion,
            'timestamp' => now()->toISOString(),
            'request_id' => $this->getRequestId(),
            'response_time' => $this->getResponseTime(),
        ];

        // Add user context if authenticated
        if ($this->currentUser) {
            $this->meta['user_id'] = $this->currentUser->id;
            $this->meta['user_type'] = get_class($this->currentUser);
        }

        // Add organization context if available
        if ($this->request && $this->request->route('organization')) {
            $this->meta['organization_id'] = $this->request->route('organization')->id;
        }
    }

    /**
     * Generate a standardized success response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param int $statusCode HTTP status code
     * @param array $headers Additional headers
     * @param bool $encryptPayload Whether to encrypt sensitive data
     * @return JsonResponse
     */
    public function success(
        mixed $data = null,
        string $message = 'Operation completed successfully',
        int $statusCode = 200,
        array $headers = [],
        bool $encryptPayload = false
    ): JsonResponse {
        $responseData = [
            'success' => true,
            'status' => 'success',
            'message' => $message,
            'data' => $data,
            'meta' => $this->meta,
        ];

        // Encrypt payload if required and contains sensitive data
        if ($encryptPayload) {
            $responseData['data'] = $this->encryptSensitiveData($responseData['data']);
        }

        // Add pagination info when the response payload wraps a paginator.
        if ($data instanceof ResourceCollection && $data->resource instanceof LengthAwarePaginator) {
            $paginator = $data->resource;
            $responseData['pagination'] = [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ];
            // Standardized list payload for clients: always provide a flat array of items.
            // Keep the original `data` shape intact for backward compatibility.
            $resolved = $data->resolve($this->request ?? request());
            $responseData['items'] = is_array($resolved) && array_key_exists('data', $resolved) ? $resolved['data'] : $resolved;
        } elseif ($data instanceof LengthAwarePaginator) {
            $responseData['pagination'] = [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'from' => $data->firstItem(),
                'to' => $data->lastItem(),
            ];
            // Standardized list payload for clients: always provide a flat array of items.
            // Keep the original `data` shape intact for backward compatibility.
            $responseData['items'] = $data->items();
        }

        return $this->buildResponse($responseData, $statusCode, $headers);
    }

    /**
     * Generate a standardized error response
     * 
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @param string $errorCode Custom error code
     * @param array $errors Detailed error information
     * @param Throwable|null $exception Optional exception for logging
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function error(
        string $message = 'An error occurred',
        int $statusCode = 400,
        string $errorCode = 'GENERIC_ERROR',
        array $errors = [],
        ?Throwable $exception = null,
        array $headers = []
    ): JsonResponse {
        $responseData = [
            'success' => false,
            'status' => 'error',
            'message' => $message,
            'error' => [
                'code' => $errorCode,
                'message' => $message,
                'status_code' => $statusCode,
                'details' => $errors,
            ],
            'meta' => $this->meta,
        ];

        // Log error if exception provided
        if ($exception) {
            $this->logError($exception, $errorCode, $statusCode);
        }

        return $this->buildResponse($responseData, $statusCode, $headers);
    }

    /**
     * Generate a validation error response
     * 
     * @param array $validationErrors Validation error details
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function validationError(
        array $validationErrors,
        string $message = 'Validation failed',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_BAD_REQUEST->value,
            'VALIDATION_ERROR',
            $validationErrors,
            null,
            $headers
        );
    }

    /**
     * Generate an unauthorized response
     * 
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function unauthorized(
        string $message = 'Unauthorized access',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_UNAUTHORIZED->value,
            'UNAUTHORIZED',
            [],
            null,
            $headers
        );
    }

    /**
     * Generate a forbidden response
     * 
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function forbidden(
        string $message = 'Access forbidden',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_FORBIDDEN->value,
            'FORBIDDEN',
            [],
            null,
            $headers
        );
    }

    /**
     * Generate a not found response
     * 
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function notFound(
        string $message = 'Resource not found',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_NOT_FOUND->value,
            'NOT_FOUND',
            [],
            null,
            $headers
        );
    }

    /**
     * Generate a conflict response
     * 
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function conflict(
        string $message = 'Resource conflict',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_CONFLICT->value,
            'CONFLICT',
            [],
            null,
            $headers
        );
    }

    /**
     * Generate a created response
     * 
     * @param mixed $data Response data
     * @param string $message Success message
     * @param array $headers Additional headers
     * @param bool $encryptPayload Whether to encrypt sensitive data
     * @return JsonResponse
     */
    public function created(
        mixed $data = null,
        string $message = 'Resource created successfully',
        array $headers = [],
        bool $encryptPayload = false
    ): JsonResponse {
        return $this->success(
            $data,
            $message,
            ResponseStatus::HTTP_CREATED->value,
            $headers,
            $encryptPayload
        );
    }

    /**
     * Generate a server error response
     * 
     * @param string $message Error message
     * @param Throwable|null $exception Optional exception for logging
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function serverError(
        string $message = 'Internal server error',
        ?Throwable $exception = null,
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_INTERNAL_SERVER_ERROR->value,
            'INTERNAL_SERVER_ERROR',
            [],
            $exception,
            $headers
        );
    }

    /**
     * Generate a service unavailable response
     * 
     * @param string $message Error message
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    public function serviceUnavailable(
        string $message = 'Service temporarily unavailable',
        array $headers = []
    ): JsonResponse {
        return $this->error(
            $message,
            ResponseStatus::HTTP_SERVICE_UNAVAILABLE->value,
            'SERVICE_UNAVAILABLE',
            [],
            null,
            $headers
        );
    }

    /**
     * Build the final response with security headers
     * 
     * @param array $data Response data
     * @param int $statusCode HTTP status code
     * @param array $headers Additional headers
     * @return JsonResponse
     */
    protected function buildResponse(array $data, int $statusCode, array $headers = []): JsonResponse
    {
        // Merge security headers with additional headers
        $responseHeaders = array_merge($this->securityHeaders, $headers);

        // Add rate limiting headers if available
        if ($this->request && method_exists($this->request, 'route')) {
            $rateLimit = collect($this->request->route()->middleware())->contains(function ($middleware) {
                return str_starts_with($middleware, 'throttle');
            });
            if ($rateLimit) {
                $responseHeaders['X-Rate-Limit-Applied'] = 'true';
            }
        }

        $response = response()->json(
            $data,
            $statusCode,
            $responseHeaders,
            JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );

        // Add security headers explicitly
        foreach ($this->securityHeaders as $header => $value) {
            $response->headers->set($header, $value);
        }

        return $response;
    }

    /**
     * Get request ID for tracing
     */
    protected function getRequestId(): string
    {
        if ($this->request) {
            return $this->request->header('X-Request-ID', Str::uuid()->toString());
        }
        return Str::uuid()->toString();
    }

    /**
     * Calculate response time (mock implementation)
     */
    protected function getResponseTime(): float
    {
        // In a real implementation, you'd track the start time
        return round(microtime(true) - LARAVEL_START, 3);
    }

    /**
     * Log error details
     * 
     * @param Throwable $exception
     * @param string $errorCode
     * @param int $statusCode
     */
    protected function logError(Throwable $exception, string $errorCode, int $statusCode): void
    {
        $logData = [
            'error_code' => $errorCode,
            'status_code' => $statusCode,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'trace' => $exception->getTraceAsString(),
            'request_id' => $this->meta['request_id'] ?? null,
            'user_id' => $this->meta['user_id'] ?? null,
            'api_version' => $this->apiVersion,
        ];

        $level = $statusCode >= 500 ? 'error' : 'warning';
        Log::log($level, 'CoreJsonResponse Error', $logData);
    }

    /**
     * Encrypt sensitive data in response
     * 
     * @param mixed $data
     * @return mixed
     */
    protected function encryptSensitiveData(mixed $data)
    {
        if (!is_array($data)) {
            return $data;
        }

        $sensitiveFields = config('coco.sensitive_fields', [
            'password', 'ssn', 'credit_card', 'bank_account', 
            'api_key', 'secret_key', 'private_key', 'token'
        ]);

        foreach ($data as $key => $value) {
            if (is_string($key) && $this->isSensitiveField($key, $sensitiveFields)) {
                try {
                    $data[$key] = encrypt($value);
                } catch (\Exception $e) {
                    Log::warning('Failed to encrypt sensitive field', [
                        'field' => $key,
                        'error' => $e->getMessage()
                    ]);
                }
            } elseif (is_array($value)) {
                $data[$key] = $this->encryptSensitiveData($value);
            }
        }

        return $data;
    }

    /**
     * Check if field is sensitive
     * 
     * @param string $field
     * @param array $sensitiveFields
     * @return bool
     */
    protected function isSensitiveField(string $field, array $sensitiveFields): bool
    {
        $fieldLower = strtolower($field);
        foreach ($sensitiveFields as $pattern) {
            if (str_contains($fieldLower, strtolower($pattern))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Set custom API version
     * 
     * @param string $version
     * @return self
     */
    public function setApiVersion(string $version): self
    {
        $this->apiVersion = $version;
        $this->meta['api_version'] = $version;
        return $this;
    }

    /**
     * Add custom metadata
     * 
     * @param string $key
     * @param mixed $value
     * @return self
     */
    public function addMeta(string $key, mixed $value): self
    {
        $this->meta[$key] = $value;
        return $this;
    }

    /**
     * Set custom security headers
     * 
     * @param array $headers
     * @return self
     */
    public function setSecurityHeaders(array $headers): self
    {
        $this->securityHeaders = array_merge($this->securityHeaders, $headers);
        return $this;
    }

    /**
     * Create CoreJsonResponse from BaseException
     * 
     * @param BaseException $exception
     * @return JsonResponse
     */
    public static function fromException(BaseException $exception): JsonResponse
    {
        $response = new static();
        
        $responseData = [
            'success' => false,
            'status' => 'error',
            'message' => $exception->getMessage(),
            'error' => [
                'code' => $exception->getErrorCode(),
                'message' => $exception->getMessage(),
                'status_code' => $exception->getStatusCode(),
                'context' => $exception->getContext(),
            ],
            'meta' => $response->meta,
        ];

        return $response->buildResponse($responseData, $exception->getStatusCode());
    }

    /**
     * Create a response for API deprecation warnings
     * 
     * @param string $message
     * @param string $newEndpoint
     * @param string $sunsetDate
     * @return JsonResponse
     */
    public function deprecationWarning(
        string $message = 'This API endpoint is deprecated',
        string $newEndpoint = '',
        string $sunsetDate = ''
    ): JsonResponse {
        $headers = [];
        if ($newEndpoint) {
            $headers['Link'] = "<{$newEndpoint}>; rel=\"successor-version\"";
        }
        if ($sunsetDate) {
            $headers['Sunset'] = $sunsetDate;
        }
        $headers['X-API-Deprecated'] = 'true';

        $data = [
            'success' => true,
            'status' => 'success',
            'message' => $message,
            'deprecation' => [
                'deprecated' => true,
                'new_endpoint' => $newEndpoint,
                'sunset_date' => $sunsetDate,
            ],
            'meta' => $this->meta,
        ];

        return $this->buildResponse($data, ResponseStatus::HTTP_OK->value, $headers);
    }
}
