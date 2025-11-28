<?php

namespace Codizium\CocoCore\Exceptions;

use Exception;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Base Exception for CocoCore Module
 * 
 * Provides a standardized base exception class that all CocoCore exceptions
 * should extend from, ensuring consistent error handling and logging.
 */
abstract class BaseException extends Exception
{
    /**
     * Additional context data
     */
    protected array $context = [];

    /**
     * Error code for API responses
     */
    protected string $errorCode;

    /**
     * HTTP status code
     */
    protected int $statusCode;

    /**
     * Constructor
     * 
     * @param string $message Exception message
     * @param int $code Exception code
     * @param Throwable|null $previous Previous exception
     * @param array $context Additional context data
     */
    public function __construct(
        string $message = 'An error occurred',
        int $code = 0,
        ?Throwable $previous = null,
        array $context = []
    ) {
        parent::__construct($message, $code, $previous);
        
        $this->context = $context;
        $this->errorCode = $this->getDefaultErrorCode();
        $this->statusCode = $this->getDefaultStatusCode();
        
        // Auto-log the exception
        $this->log();
    }

    /**
     * Get the default error code
     * 
     * @return string
     */
    abstract protected function getDefaultErrorCode(): string;

    /**
     * Get the default HTTP status code
     * 
     * @return int
     */
    abstract protected function getDefaultStatusCode(): int;

    /**
     * Get error code
     * 
     * @return string
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    /**
     * Set error code
     * 
     * @param string $errorCode
     * @return self
     */
    public function setErrorCode(string $errorCode): self
    {
        $this->errorCode = $errorCode;
        return $this;
    }

    /**
     * Get HTTP status code
     * 
     * @return int
     */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Set HTTP status code
     * 
     * @param int $statusCode
     * @return self
     */
    public function setStatusCode(int $statusCode): self
    {
        $this->statusCode = $statusCode;
        return $this;
    }

    /**
     * Get context data
     * 
     * @return array
     */
    public function getContext(): array
    {
        return $this->context;
    }

    /**
     * Add context data
     * 
     * @param string $key Context key
     * @param mixed $value Context value
     * @return self
     */
    public function addContext(string $key, mixed $value): self
    {
        $this->context[$key] = $value;
        return $this;
    }

    /**
     * Merge context data
     * 
     * @param array $context Context data to merge
     * @return self
     */
    public function mergeContext(array $context): self
    {
        $this->context = array_merge($this->context, $context);
        return $this;
    }

    /**
     * Log the exception
     * 
     * @return void
     */
    protected function log(): void
    {
        $logData = [
            'message' => $this->getMessage(),
            'code' => $this->getCode(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'error_code' => $this->errorCode,
            'status_code' => $this->statusCode,
            'context' => $this->context,
            'trace' => $this->getTraceAsString(),
        ];

        // Determine log level based on status code
        $level = $this->determineLogLevel($this->statusCode);
        
        Log::log($level, 'CocoCore Exception', $logData);
    }

    /**
     * Determine log level based on HTTP status code
     * 
     * @param int $statusCode
     * @return string
     */
    protected function determineLogLevel(int $statusCode): string
    {
        if ($statusCode >= 500) {
            return 'error';
        } elseif ($statusCode >= 400) {
            return 'warning';
        } else {
            return 'info';
        }
    }

    /**
     * Convert exception to array for API responses
     * 
     * @param Request|null $request
     * @return array
     */
    public function toArray(?Request $request = null): array
    {
        return [
            'error' => [
                'code' => $this->errorCode,
                'message' => $this->getMessage(),
                'status_code' => $this->statusCode,
                'context' => $this->context,
            ],
            'meta' => [
                'timestamp' => now()->toISOString(),
                'request_id' => $request?->header('X-Request-ID') ?? uniqid(),
                'user_id' => user()->id,
            ]
        ];
    }

    /**
     * Convert exception to JSON response
     * 
     * @param Request|null $request
     * @return Response
     */
    public function toResponse(?Request $request = null)
    {
        return response()->json(
            $this->toArray($request),
            $this->statusCode,
            [],
            JSON_UNESCAPED_SLASHES
        );
    }

    /**
     * Create exception from previous exception with additional context
     * 
     * @param Throwable $previous
     * @param array $context Additional context
     * @return static
     */
    public static function fromThrowable(Throwable $previous, array $context = []): static
    {
        return new static(
            $previous->getMessage(),
            $previous->getCode(),
            $previous,
            $context
        );
    }

    /**
     * Get the exception name for logging
     * 
     * @return string
     */
    public function getExceptionName(): string
    {
        $className = get_class($this);
        $parts = explode('\\', $className);
        return end($parts);
    }

    /**
     * Check if this is a business logic error
     * 
     * @return bool
     */
    public function isBusinessError(): bool
    {
        return $this->statusCode >= 400 && $this->statusCode < 500;
    }

    /**
     * Check if this is a system error
     * 
     * @return bool
     */
    public function isSystemError(): bool
    {
        return $this->statusCode >= 500;
    }

    /**
     * Check if this is a validation error
     * 
     * @return bool
     */
    public function isValidationError(): bool
    {
        return $this->statusCode === 422;
    }

    /**
     * Check if this is an authorization error
     * 
     * @return bool
     */
    public function isAuthorizationError(): bool
    {
        return $this->statusCode === 403;
    }

    /**
     * Check if this is an authentication error
     * 
     * @return bool
     */
    public function isAuthenticationError(): bool
    {
        return $this->statusCode === 401;
    }

    /**
     * Check if this is a not found error
     * 
     * @return bool
     */
    public function isNotFoundError(): bool
    {
        return $this->statusCode === 404;
    }
}