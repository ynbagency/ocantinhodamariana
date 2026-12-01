<?php
namespace App\Domain\Social;

use RuntimeException;
use Throwable;

/**
 * A provider failure, classified by what is safe to do next:
 * - transient: the post was certainly not created; retry automatically;
 * - permanent: retrying will not help (bad token, missing permission, rejected content);
 * - ambiguous: the request may have created the post; never retry automatically.
 */
class SocialPublishException extends RuntimeException
{
    public const TRANSIENT = 'transient';
    public const PERMANENT = 'permanent';
    public const AMBIGUOUS = 'ambiguous';

    public function __construct(public readonly string $kind, string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
