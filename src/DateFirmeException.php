<?php

declare(strict_types=1);

namespace MentorSync\DateFirme;

/**
 * A lookup that did not return company data. $error is the API's error code:
 * invalid_cui, not_found, invalid_key, quota_exceeded, anaf_unavailable, too_many_requests, network_error.
 */
class DateFirmeException extends \RuntimeException
{
    public function __construct(public readonly string $error, string $message, public readonly int $httpStatus = 0)
    {
        parent::__construct($message, $httpStatus);
    }
}
