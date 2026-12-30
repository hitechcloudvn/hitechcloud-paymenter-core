<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Reseller Core for Paymenter"></p>

# HiTechCloud Reseller Core for Paymenter: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

Shared PHP code of the nine HiTechCloud server extensions for Paymenter.

Download: [PowerPoint](hitechcloud-paymenter-core-en.pptx) · [PDF](hitechcloud-paymenter-core-en.pdf)

## What Paymenter needs added

| Before | With this project |
| --- | --- |
| Paymenter does not tell a server extension about renewals | A listener on the paid invoice renews the service |
| Extensions cannot run Composer inside Paymenter | build-extension bundles the libraries with an autoloader |
| Products and plans are typed in one by one | hitechcloud:import creates them with markup and all cycles |

## What the library provides

<img src="images/features-en.png" alt="Server base class; Renewal listener; Import command; Client area; Extension builder; Shared tests">

## Life of a service in Paymenter

<img src="images/flow-en.png" alt="First invoice paid → Ordered and paid → Renewal invoice paid → Service ends">

## What is in the repository

| Part | What it does |
| --- | --- |
| src/BaseServer.php | Config forms, lifecycle, client area fields and buttons |
| src/RenewalListener.php, Hooks.php | Renewal on Invoice\Paid and command registration |
| src/Importer.php, ImportCommand.php | Product import with markup |
| templates/extension/ + bin/ | Extension skeleton and build-extension |
| src/Testing/ | Stubs, mock API and shared test cases |

## Work on the library

1. Clone the repository and run composer update
2. Run PHPUnit, PHPStan and PHP_CodeSniffer
3. Build one extension with bin/build-extension

```bash
git clone \
  https://github.com/hitechcloudvn/hitechcloud-paymenter-core
cd hitechcloud-paymenter-core
composer update
vendor/bin/phpunit
vendor/bin/phpstan analyse
vendor/bin/phpcs

# build an extension into a Paymenter tree
bin/build-extension storage \
  /path/to/paymenter/extensions/Servers
```

## Status and limits

- **One extension tested end to end.** Storage ran in Paymenter 1.6.1 with OTE; the others are built from the same code
- **No domains.** Paymenter has no registrar extension type
- **Requirements.** PHP 8.3 or newer, Composer; extensions target Paymenter 1.6+

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-paymenter-core-en.pdf)
