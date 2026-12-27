# Extension đại lý HiTechCloud cho Paymenter — lõi

[English](README.md)

Mã dùng chung của các server extension HiTechCloud cho [Paymenter](https://paymenter.org): bán lại dịch vụ của [my.hitechcloud.vn](https://my.hitechcloud.vn) qua User API công khai. Mỗi nhóm dịch vụ một extension; gói này nằm sẵn trong zip phát hành của từng extension.

| Repo | Extension | Nhóm |
|---|---|---|
| [hitechcloud-paymenter-cloudserver](https://github.com/hitechcloudvn/hitechcloud-paymenter-cloudserver) | `HiTechCloudCloudserver` | Cloud Server |
| [hitechcloud-paymenter-gpu](https://github.com/hitechcloudvn/hitechcloud-paymenter-gpu) | `HiTechCloudGpu` | Cloud GPU |
| [hitechcloud-paymenter-dedicated](https://github.com/hitechcloudvn/hitechcloud-paymenter-dedicated) | `HiTechCloudDedicated` | Máy chủ riêng & Colocation |
| [hitechcloud-paymenter-storage](https://github.com/hitechcloudvn/hitechcloud-paymenter-storage) | `HiTechCloudStorage` | Lưu trữ & Sao lưu |
| [hitechcloud-paymenter-hostingemail](https://github.com/hitechcloudvn/hitechcloud-paymenter-hostingemail) | `HiTechCloudHostingemail` | Hosting & Email |
| [hitechcloud-paymenter-ssl](https://github.com/hitechcloudvn/hitechcloud-paymenter-ssl) | `HiTechCloudSsl` | Chứng chỉ SSL |
| [hitechcloud-paymenter-dns](https://github.com/hitechcloudvn/hitechcloud-paymenter-dns) | `HiTechCloudDns` | DNS Hosting |
| [hitechcloud-paymenter-licenses](https://github.com/hitechcloudvn/hitechcloud-paymenter-licenses) | `HiTechCloudLicenses` | Bản quyền phần mềm |
| [hitechcloud-paymenter-services](https://github.com/hitechcloudvn/hitechcloud-paymenter-services) | `HiTechCloudServices` | Dịch vụ quản lý & Mạng |

Không có tên miền: Paymenter không có loại extension registrar.

## Thành phần

| Đường dẫn | Việc |
|---|---|
| `src/BaseServer.php` | Lớp gốc server extension: form cấu hình, `createServer`, `suspendServer`, `unsuspendServer`, `terminateServer`, `upgradeServer`, `getActions`, tab trang khách, nút thao tác |
| `src/RenewalListener.php`, `src/Hooks.php` | Gia hạn dịch vụ gốc khi khách trả hoá đơn gia hạn (Paymenter không có hook gia hạn); đăng ký lệnh `hitechcloud:import` |
| `src/Importer.php`, `src/ImportCommand.php` | Nhập sản phẩm kèm markup, mỗi chu kỳ HiTechCloud một gói |
| `templates/extension/`, `bin/build-extension` | Dựng thư mục extension có autoloader riêng và thư viện đi kèm (Paymenter không cần chạy Composer) |
| `src/Testing/` | Stub Paymenter, API HTTP giả lập và bộ kiểm thử vòng đời dùng chung cho CI của mọi extension |

Phần cấp phát nằm ở [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php) trên [PHP SDK](https://github.com/hitechcloudvn/hitechcloud-sdk) chính thức. Paymenter 1.6 dùng Guzzle 8; SDK (v2.0.0, khai báo Guzzle ^7.5) đã chạy với Guzzle 8 của Paymenter trên OTE không lỗi, nên gói không kèm Guzzle.

## Phát triển

```bash
git clone --depth 1 -b v2.0.0 https://github.com/hitechcloudvn/hitechcloud-sdk vendor-src/hitechcloud-sdk
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/build-extension storage /đường/dẫn/paymenter/extensions/Servers
```

## Giấy phép

MIT
