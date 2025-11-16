<?php
namespace Codizium\CocoCore\Controllers\API;

use Codizium\CocoCore\Controllers\BaseController;
use Codizium\CocoCore\Models\Member;
use Codizium\CocoCore\Models\Organization;
use Codizium\CocoCore\Requests\CreateMemberRequest;
use Codizium\CocoCore\Services\MemberService;

class MemberAPIController extends BaseController
{
    protected MemberService $memberService;
    public function __construct(MemberService $memberService)
    {
        $this->middleware("auth:sanctum");
        $this->memberService = $memberService;
    }


    public function store(Organization $org, CreateMemberRequest $request)
    {
        $member = $this->memberService->create( $request->all());
        if($request->hasFile('avatar')){
            $member->attach($request->file('avatar'),'avatar');
        }
        $this->sendResponse($member, "Member created successfully");
    }

    public function show(Organization $org, $id)
    {
        $member = $this->memberService->find($id);
        return $this->sendResponse($member, "Member found");
    }

    public function update(Organization $org, $id, CreateMemberRequest $request)
    {
        $member = $this->memberService->update($id, $request->all());
        if($request->hasFile('avatar')){
            $member->detach('avatar');
            $member->attach($request->file('avatar'),'avatar');
        }
        return $this->sendResponse($member, "Member updated successfully");
    }

    public function destroy(Organization $org, $id)
    {
        $this->memberService->delete($id);
        return $this->sendSuccess("Member deleted successfully");
    }
}