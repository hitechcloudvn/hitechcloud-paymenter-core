<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Tests;

use HiTechCloud\Paymenter\BaseServer;
use HiTechCloud\Paymenter\Testing\ServerTestCase;

final class CloudserverServer extends BaseServer
{
    public const GROUP = 'cloudserver';
}

final class CloudserverServerTest extends ServerTestCase
{
    protected function extensionClass(): string
    {
        return CloudserverServer::class;
    }
}
