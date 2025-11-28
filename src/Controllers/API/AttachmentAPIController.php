<?php
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Helpers\CoreJsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AttachmentAPIController extends BaseController
{
    protected CoreJsonResponse $response;

    public function __construct()
    {
        parent::__construct();
        $this->response = new CoreJsonResponse(null, request());
    }

    /**
     * Store an attachment on a model
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_type' => 'required|string',
            'model_id' => 'required|string',
            'file' => 'required|file',
            'label' => 'nullable|string',
            'storage' => 'nullable|string|default:public',
            'path' => 'nullable|string|default:attachments',
        ]);

        try {
            $modelClass = $validated['model_type'];
            $model = $modelClass::findOrFail($validated['model_id']);

            $attachment = $model->attach(
                $request->file('file'),
                $validated['label'] ?? null,
                $validated['storage'] ?? 'public',
                $validated['path'] ?? 'attachments'
            );

            return $this->response->created(
                $attachment,
                'Attachment uploaded successfully'
            );
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to upload attachment: ' . $e->getMessage(),
                500,
                'ATTACHMENT_UPLOAD_ERROR',
                [],
                $e
            );
        }
    }

    /**
     * Delete an attachment
     * @param string $attachmentId
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($attachmentId, Request $request): JsonResponse
    {
        $validated = $request->validate([
            'model_type' => 'required|string',
            'model_id' => 'required|string',
            'force' => 'nullable|boolean|default:false',
        ]);

        try {
            $modelClass = $validated['model_type'];
            $model = $modelClass::findOrFail($validated['model_id']);

            $deleted = $model->deleteAttachment($attachmentId, $validated['force'] ?? false);

            if ($deleted) {
                return $this->response->success(
                    ['deleted' => true],
                    'Attachment deleted successfully'
                );
            } else {
                return $this->response->notFound('Attachment not found');
            }
        } catch (\Exception $e) {
            return $this->response->error(
                'Failed to delete attachment: ' . $e->getMessage(),
                500,
                'ATTACHMENT_DELETE_ERROR',
                [],
                $e
            );
        }
    }
}