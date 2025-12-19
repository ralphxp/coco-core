<?php
namespace Codizium\CocoCore\Traits;

use Codizium\CocoCore\Models\Attachment;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

trait HasAttachment
{

    /**
     * Summary of attachments
     * @return MorphMany<\Illuminate\Database\Eloquent\Concerns\TRelatedModel, HasAttachment>
     */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'model');
    }

    /**
     * Summary of getAttachment
     * @param string $label
     * @return Attachment|null
     */
    public function getAttachment(string $label): Attachment|null
    {
        return $this->attachments()->latest()->where('label', $label)->first();
    }

    public function getAttachments(string $label): Collection|Attachment|null
    {
        return $this->attachments()->latest()->where('label', $label)->get();
    }

     /**
     * *
     * @param string $label
     * @return bool
     */
    public function hasAttachment(string $label):bool
    {
        if($this->getAttachment($label))
        {
            return true;
        }

        return false;
    }

    /**
     * Summary of addAttachment
     * @param \Illuminate\Http\UploadedFile $file
     * @param string $label
     * @param string $storage
     * @param string $path
     * @return Codizum\CocoCore\Models\Attachment
     */
    public function attach(
        UploadedFile $file,
        $label = null,
        $storage = 'public',
        $path = 'attachments'
    ) {
        $storedPath = $file->store($path, $storage);

        return $this->attachments()->create([
            'label' => $label,
            'file_type' => $file->getClientMimeType(),
            'file_path' => $storedPath,
            'file_url' => Storage::disk($storage)->url($storedPath),
            'storage_type' => $storage,
        ]);
    }

    /**w
     * Summary of deleteAttachment
     * @param string $attachmentId
     * @param bool $force
     * @return bool
     */
    public function deleteAttachment(string $attachmentId, bool $force = false): bool
    {
        $attachment = $this->attachments()->findOrFail($attachmentId);

        if(!$attachment->exists){
            return false;
        }

        $del = Storage::disk($attachment->storage_type)->delete($attachment->file_path);

        if(!$del){
            return false;
        }

        if ($force) {
            return $attachment->forceDelete();
        }

        return $attachment->delete();
    }

    public function detach( $label = null): bool
    {
        $attachment = $this->attachments()
            ->when($label, fn($q) => $q->where('label', $label))
            ->latest()
            ->first();

        if (!$attachment) {
            return false;
        }

        return $this->deleteAttachment($attachment->id);
    }

    /**
     * Summary of getAttachmentUrl
     * @param string $label
     */
    public function getAttachmentUrl( $label = null): ?string
    {
        $attachment = $this->attachments()
            ->when($label, fn($q) => $q->where('label', $label))
            ->latest()
            ->first();

        return $attachment?->file_url;
    }
}
