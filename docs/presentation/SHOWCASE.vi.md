<p align="center"><img src="images/banner-vi.png" alt="HiTechCloud Reseller Core cho Paymenter"></p>

# Showcase: HiTechCloud Reseller Core cho Paymenter

[English](SHOWCASE.md) · **Tiếng Việt** · [Về README](../../README.vi.md)

Mã PHP dùng chung của chín server extension HiTechCloud cho Paymenter.

Tải về: [PowerPoint](hitechcloud-paymenter-core-vi.pptx) · [PDF](hitechcloud-paymenter-core-vi.pdf)

## Những gì cần thêm cho Paymenter

| Trước đây | Với dự án này |
| --- | --- |
| Paymenter không báo cho server extension khi gia hạn | Listener trên hoá đơn đã trả sẽ gia hạn dịch vụ |
| Extension không chạy được Composer trong Paymenter | build-extension đóng gói thư viện kèm autoloader |
| Sản phẩm và plan phải nhập từng cái | hitechcloud:import tạo sẵn kèm markup và đủ chu kỳ |

## Thư viện cung cấp những gì

<img src="images/features-vi.png" alt="Lớp server gốc; Listener gia hạn; Lệnh nhập sản phẩm; Trang khách; Đóng gói extension; Bộ test dùng chung">

## Vòng đời dịch vụ trong Paymenter

<img src="images/flow-vi.png" alt="Trả hoá đơn đầu → Đặt và trả tiền → Trả hoá đơn gia hạn → Kết thúc dịch vụ">

## Trong repo có gì

| Thành phần | Nhiệm vụ |
| --- | --- |
| src/BaseServer.php | Form cấu hình, vòng đời, trường và nút ở trang khách |
| src/RenewalListener.php, Hooks.php | Gia hạn theo Invoice\Paid và đăng ký lệnh |
| src/Importer.php, ImportCommand.php | Nhập sản phẩm kèm markup |
| templates/extension/ + bin/ | Khung extension và build-extension |
| src/Testing/ | Stub, API giả lập và test dùng chung |

## Làm việc với thư viện

1. Clone repo rồi chạy composer update
2. Chạy PHPUnit, PHPStan và PHP_CodeSniffer
3. Dựng một extension bằng bin/build-extension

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

## Tình trạng và giới hạn

- **Một extension đã thử trọn luồng.** Storage đã chạy trong Paymenter 1.6.1 với OTE; các extension khác dựng từ cùng mã
- **Không có tên miền.** Paymenter không có loại extension registrar
- **Yêu cầu.** PHP 8.3 trở lên, Composer; các extension dành cho Paymenter 1.6+

## Xem trước bài giới thiệu

[<img src="images/deck-vi.png" alt="Xem trước bài giới thiệu">](hitechcloud-paymenter-core-vi.pdf)
