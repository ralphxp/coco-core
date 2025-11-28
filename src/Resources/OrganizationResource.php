<?php

namespace Codizium\CocoCore\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrganizationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
            'deleted_at' => $this->deleted_at,
            'logo' => $this->hasAttachment('logo')? to_base64($this->getAttachmentUrl('logo')) : null,
            'id' => $this->id,
            'name' => $this->name,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'zip' => $this->zip,
            'country' => $this->country,
            'phone' => $this->phone,
            'email' => $this->email,
            'website' => $this->website,
            'rc_number' => $this->rc_number,
            'firs_tin' => $this->firs_tin,
            'meta_data' => $this->meta_data,
            'attachments' => $this->when($request->get('withAttachments'), fn()=>$this->attachments),
            'artifacts' => $this->when($request->get('withArtifacts'), fn()=>$this->artifacts),
            'features' => $this->when($request->get('withFeatures'), fn()=>$this->features)
        ];
    }
}
