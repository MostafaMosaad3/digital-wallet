<?php

namespace App\Enums;

enum WebhookStatus: string
{
    case Pending = 'pending';
    case Processing = 'processing';
    case Processed = 'processed';
    case PartiallyFailed = 'partially_failed';
    case Failed = 'failed';
}
