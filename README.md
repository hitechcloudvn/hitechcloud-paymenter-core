# HiTechCloud reseller extensions for Paymenter — core

[Tiếng Việt](README.vi.md)

Shared code of the HiTechCloud server extensions for [Paymenter](https://paymenter.org): resell services of [my.hitechcloud.vn](https://my.hitechcloud.vn) through the public HiTechCloud User API. One extension per service group; this package is bundled in each extension's release zip.

| Repository | Extension | Group |
|---|---|---|
| [hitechcloud-paymenter-cloudserver](https://github.com/hitechcloudvn/hitechcloud-paymenter-cloudserver) | `HiTechCloudCloudserver` | Cloud Server |
| [hitechcloud-paymenter-gpu](https://github.com/hitechcloudvn/hitechcloud-paymenter-gpu) | `HiTechCloudGpu` | Cloud GPU |
| [hitechcloud-paymenter-dedicated](https://github.com/hitechcloudvn/hitechcloud-paymenter-dedicated) | `HiTechCloudDedicated` | Dedicated Server & Colocation |
| [hitechcloud-paymenter-storage](https://github.com/hitechcloudvn/hitechcloud-paymenter-storage) | `HiTechCloudStorage` | Storage & Backup |
| [hitechcloud-paymenter-hostingemail](https://github.com/hitechcloudvn/hitechcloud-paymenter-hostingemail) | `HiTechCloudHostingemail` | Hosting & Email |
| [hitechcloud-paymenter-ssl](https://github.com/hitechcloudvn/hitechcloud-paymenter-ssl) | `HiTechCloudSsl` | SSL Certificates |
| [hitechcloud-paymenter-dns](https://github.com/hitechcloudvn/hitechcloud-paymenter-dns) | `HiTechCloudDns` | DNS Hosting |
| [hitechcloud-paymenter-licenses](https://github.com/hitechcloudvn/hitechcloud-paymenter-licenses) | `HiTechCloudLicenses` | Software Licenses |
| [hitechcloud-paymenter-services](https://github.com/hitechcloudvn/hitechcloud-paymenter-services) | `HiTechCloudServices` | Managed & Network Services |

Domains are not offered: Paymenter has no registrar extension type.

## What is in here

| Path | Purpose |
|---|---|
| `src/BaseServer.php` | Server extension base: config forms, `createServer`, `suspendServer`, `unsuspendServer`, `terminateServer`, `upgradeServer`, `getActions`, client-area tab, action buttons |
| `src/RenewalListener.php`, `src/Hooks.php` | Renews the upstream service when a renewal invoice is paid (Paymenter has no renewal hook); registers `hitechcloud:import` |
| `src/Importer.php`, `src/ImportCommand.php` | Product import with markup, one plan per HiTechCloud cycle |
| `templates/extension/`, `bin/build-extension` | Builds an extension folder with its own autoloader and bundled libraries (no Composer needed in Paymenter) |
| `src/Testing/` | Paymenter stubs, mock HTTP API and the shared lifecycle test-suite used by every extension's CI |

Provisioning lives in [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php) on top of the official [PHP SDK](https://github.com/hitechcloudvn/hitechcloud-sdk). Paymenter 1.6 ships Guzzle 8; the SDK (v2.0.0, which declares Guzzle ^7.5) was run against Paymenter's Guzzle 8 on OTE without problems, so the bundle does not include Guzzle.

## Development

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/build-extension storage /path/to/paymenter/extensions/Servers
```

## License

MIT
