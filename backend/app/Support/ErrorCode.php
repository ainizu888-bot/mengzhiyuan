<?php

namespace App\Support;

class ErrorCode
{
    public const UNAUTHORIZED = 1001;

    public const FORBIDDEN = 2001;

    public const AUTH_FAILED = 3001;

    public const INVALID_INVITE_CODE = 3003;

    public const INVITE_DIRECT_LIMIT = 3004;

    public const VALIDATION_ERROR = 4001;

    public const NOT_FOUND = 4002;

    public const DEPOSIT_INVALID_STATUS = 4007;

    public const DEPOSIT_AMOUNT_INVALID = 4008;

    public const DEPOSIT_ALREADY_CONFIRMED = 4009;

    public const PROJECT_PRE_INVEST_INVALID = 4010;

    public const PROJECT_PRE_INVEST_INSUFFICIENT_POOL = 4011;

    public const PROJECT_INVEST_INVALID = 4012;

    public const PROJECT_INVEST_INSUFFICIENT_BALANCE = 4013;

    public const PROJECT_INVEST_NOT_ALLOWED = 4014;

    public const INTERNAL_ERROR = 5000;
}
