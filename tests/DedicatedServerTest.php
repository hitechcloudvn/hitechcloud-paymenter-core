<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Tests;

use HiTechCloud\Paymenter\BaseServer;
use HiTechCloud\Paymenter\Testing\ServerTestCase;

final class DedicatedServer extends BaseServer
{
    public const GROUP = 'dedicated';
}

final class DedicatedServerTest extends ServerTestCase
{
    protected function extensionClass(): string
    {
        return DedicatedServer::class;
    }
}
