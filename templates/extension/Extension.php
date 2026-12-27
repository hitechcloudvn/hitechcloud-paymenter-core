<?php

declare(strict_types=1);

namespace Paymenter\Extensions\Servers\{{CLASS}};

use App\Attributes\ExtensionMeta;
use HiTechCloud\Paymenter\BaseServer;

// Release zips bundle the libraries in lib/; a Composer install autoloads them instead.
if (is_file(__DIR__ . '/lib/autoload.php')) {
    require_once __DIR__ . '/lib/autoload.php';
}

#[ExtensionMeta(
    name: 'HiTechCloud {{TITLE}}',
    description: 'Resell HiTechCloud {{TITLE}} from my.hitechcloud.vn through the HiTechCloud User API',
    version: '{{VERSION}}',
    author: 'HiTechCloud',
    url: 'https://github.com/hitechcloudvn/hitechcloud-paymenter-{{GROUP}}',
)]
class {{CLASS}} extends BaseServer
{
    public const GROUP = '{{GROUP}}';
}
