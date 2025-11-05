<?php

namespace Codizium\CocoCore\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Attachment extends BaseModel
{
    use SoftDeletes;

    protected $table = "core_attachments";

    protected $fillable = [
        'model_id',
        'model_type',
        'label',
        'file_type',
        'file_path',
        'file_url',
        'storage_type',
    ];

    public $incrementing = false;
    protected $keyType = 'string';

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });

        static::forceDeleted(function ($model) {
            if (Storage::disk($model->storage_type)->exists($model->file_path)) {
                Storage::disk($model->storage_type)->delete($model->file_path);
            }
        });
    }
}
