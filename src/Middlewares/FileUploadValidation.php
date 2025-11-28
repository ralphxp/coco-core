<?php

namespace Codizium\CocoCore\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FileUploadValidation
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $files = $request->allFiles();

        if (!empty($files)) {
            foreach ($files as $key => $file) {
                if (is_array($file)) {
                    // Multiple files
                    foreach ($file as $singleFile) {
                        if (!$this->validateFile($singleFile, $key)) {
                            return response()->json([
                                'error' => 'Invalid file upload',
                                'field' => $key
                            ], 400);
                        }
                    }
                } else {
                    // Single file
                    if (!$this->validateFile($file, $key)) {
                        return response()->json([
                            'error' => 'Invalid file upload',
                            'field' => $key
                        ], 400);
                    }
                }
            }
        }

        return $next($request);
    }

    /**
     * Validate a single file
     */
    private function validateFile($file, string $fieldName): bool
    {
        if (!$file || !$file->isValid()) {
            Log::warning('File Upload Validation: Invalid file', [
                'field' => $fieldName,
                'error' => $file ? $file->getError() : 'No file'
            ]);
            return false;
        }

        // Check file size (max 10MB)
        $maxSize = config('coco.max_file_size', 10 * 1024 * 1024); // 10MB default
        if ($file->getSize() > $maxSize) {
            Log::warning('File Upload Validation: File too large', [
                'field' => $fieldName,
                'size' => $file->getSize(),
                'max_size' => $maxSize
            ]);
            return false;
        }

        // Check MIME type
        $allowedMimes = config('coco.allowed_file_types', [
            'image/jpeg',
            'image/png',
            'image/gif',
            'application/pdf',
            'text/plain',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ]);

        $mimeType = $file->getMimeType();
        if (!in_array($mimeType, $allowedMimes)) {
            Log::warning('File Upload Validation: Invalid MIME type', [
                'field' => $fieldName,
                'mime_type' => $mimeType,
                'allowed' => $allowedMimes
            ]);
            return false;
        }

        // Check file extension matches MIME type
        $extension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = config('coco.allowed_file_extensions', [
            'jpg', 'jpeg', 'png', 'gif', 'pdf', 'txt', 'doc', 'docx'
        ]);

        if (!in_array($extension, $allowedExtensions)) {
            Log::warning('File Upload Validation: Invalid extension', [
                'field' => $fieldName,
                'extension' => $extension,
                'allowed' => $allowedExtensions
            ]);
            return false;
        }

        // Additional security: check for malicious content in filename
        $filename = $file->getClientOriginalName();
        if (preg_match('/[<>\"\'\\|\\?\\*]/', $filename)) {
            Log::warning('File Upload Validation: Suspicious filename', [
                'field' => $fieldName,
                'filename' => $filename
            ]);
            return false;
        }

        return true;
    }
}