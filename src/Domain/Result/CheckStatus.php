<?php

declare(strict_types=1);

namespace InfraWatchdog\Domain\Result;

enum CheckStatus: string
{
    case Ok = 'ok';
    case Failed = 'failed';
}
