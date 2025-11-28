<?php

namespace Codizium\CocoCore\Enums;

enum KycStatus: string
{
    case PENDING = 'pending';
    case VERIFIED = 'verified';
    case REJECTED = 'rejected';
    case IN_REVIEW = 'in_review';
}