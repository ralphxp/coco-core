<?php

namespace Codizium\CocoCore\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'firstName' => preg_split('/\s/', $this->name)[0],
            'lastName' => preg_split('/\s/', $this->name)[1] ?? '',
            'first_name' => preg_split('/\s/', $this->name)[0],
            'last_name' => preg_split('/\s/', $this->name)[1] ?? '',
            'email' => $this->email,
            'username' => $this->username,
            'phone' => $this->phone,
            'organization_id' => $this->organization_id,
            'meta_info' => $this->meta_info,
            'avatar' => $this->hasAttachment('profile-icon') ? to_base64($this->getAttachmentUrl('profile-icon')) : to_base64('assets/img/user-default.png', 'assets'),
            'roles' => $this->roles->pluck('name'),
            'createdAt' => $this->created_at,
            'updatedAt' => $this->updated_at,
            'status' => $this->isActive() ? 'Active' : 'Inactive',
            'has_pending_member_request' => $this->hasMemberRequestPending(),
            'member_request_status' => $this->member_request->status ?? 'pending',
        ];
    }
}
