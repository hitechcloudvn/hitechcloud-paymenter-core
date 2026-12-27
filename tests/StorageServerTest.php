<?php

declare(strict_types=1);

namespace HiTechCloud\Paymenter\Tests;

use HiTechCloud\Paymenter\BaseServer;
use HiTechCloud\Paymenter\Testing\ServerTestCase;

final class StorageServer extends BaseServer
{
    public const GROUP = 'storage';
}

final class StorageServerTest extends ServerTestCase
{
    protected function extensionClass(): string
    {
        return StorageServer::class;
    }
}
