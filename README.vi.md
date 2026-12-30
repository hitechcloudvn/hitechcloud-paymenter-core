<p align="center"><img src="docs/presentation/images/banner-vi.png" alt="HiTechCloud Reseller Core cho Paymenter: Mã PHP dùng chung của chín server extension HiTechCloud cho Paymenter"></p>

# HiTechCloud Reseller Core cho Paymenter

[English](README.md) · **Tiếng Việt**

Thư viện cho các server extension HiTechCloud dành cho [Paymenter](https://paymenter.org). Thư viện bổ sung lớp server gốc, gia hạn khi hoá đơn được trả và lệnh `hitechcloud:import`, dựa trên engine [hitechcloud-reseller-php](https://github.com/hitechcloudvn/hitechcloud-reseller-php) và User API công khai của [my.hitechcloud.vn](https://my.hitechcloud.vn). Thư viện nằm sẵn trong zip của từng extension; không có tên miền vì Paymenter không có loại extension registrar.

**Showcase**: [tính năng, luồng xử lý, thành phần](docs/presentation/SHOWCASE.vi.md) · **Bài giới thiệu**: [PowerPoint](docs/presentation/hitechcloud-paymenter-core-vi.pptx), [PDF](docs/presentation/hitechcloud-paymenter-core-vi.pdf)

<p align="center"><img src="docs/presentation/images/features-vi.png" alt="Thư viện cung cấp những gì: Lớp server gốc; Listener gia hạn; Lệnh nhập sản phẩm; Trang khách; Đóng gói extension; Bộ test dùng chung"></p>

## Cách hoạt động

<p align="center"><img src="docs/presentation/images/flow-vi.png" alt="Trả hoá đơn đầu → Đặt và trả tiền → Trả hoá đơn gia hạn → Kết thúc dịch vụ"></p>

## Extension theo nhóm dịch vụ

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
composer update
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
bin/build-extension storage /đường/dẫn/paymenter/extensions/Servers
```

## Giấy phép

MIT

## Tài liệu dự án

[Giấy phép](LICENSE) · [Chính sách bảo mật](SECURITY.md) · [Đóng góp](CONTRIBUTING.md) · [Quy tắc ứng xử](CODE_OF_CONDUCT.md) · [Hỗ trợ](SUPPORT.md) · [Nhật ký thay đổi](CHANGELOG.vi.md)
