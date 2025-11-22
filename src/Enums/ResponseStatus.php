<?php
namespace Codizium\CocoCore\Enums;


enum ResponseStatus: int
{
    case UNKNOWN = 0;
    case NOT_FOUND = 1;
    case IN_PROGRESS = 2;
    case COMPLETED = 3;
    case FAILED = 4;
    case CANCELLED = 5;
    case COMPLETED_FAILED = 6;
    case CANCELLED_FAILED = 7;
    case HTTP_OK = 200;
    case HTTP_CREATED = 201;
    case HTTP_BAD_REQUEST = 400;
    case HTTP_UNAUTHORIZED = 401;
    case HTTP_FORBIDDEN = 403;
    case HTTP_NOT_FOUND = 404;
    case HTTP_CONFLICT = 409;
    case HTTP_INTERNAL_SERVER_ERROR = 500;
    case HTTP_SERVICE_UNAVAILABLE = 503;
}