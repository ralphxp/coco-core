<?php
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Illuminate\Http\Request;


class AttachmentAPIController extends BaseController
{
    /**
     * Store an attachment on a model
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'model_type' => 'required|string',
            'model_id' => 'required|string',
            'file' => 'required|file',
            'label' => 'nullable|string',
            'storage' => 'nullable|string|default:public',
            'path' => 'nullable|string|default:attachments',
        ]);

        $modelClass =  $validated['model_type'];
        $model = $modelClass::findOrFail($validated['model_id']);

        $attachment = $model->attach(
            $request->file('file'),
            $validated['label'] ?? null,
            $validated['storage'] ?? 'public',
            $validated['path'] ?? 'attachments'
        );

        return response()->json($attachment, 201);
    }

    /**
     * Delete an attachment
     * @param string $attachmentId
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($attachmentId, Request $request)
    {
        $validated = $request->validate([
            'model_type' => 'required|string',
            'model_id' => 'required|string',
            'force' => 'nullable|boolean|default:false',
        ]);

        $modelClass =  $validated['model_type'];
        $model = $modelClass::findOrFail($validated['model_id']);

        $deleted = $model->deleteAttachment($attachmentId, $validated['force'] ?? false);

        return response()->json(['success' => $deleted], $deleted ? 200 : 404);
    }
}