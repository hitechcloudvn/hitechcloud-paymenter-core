# Nhật ký thay đổi

## [0.1.1] - 2026-12-27

### Thay đổi
- `bin/build-extension` đọc được `hitechcloud/sdk` cài từ Packagist (mã nằm trong `sdk/php/`).
- Thư viện phụ thuộc (`hitechcloud/reseller`, `hitechcloud/sdk`) lấy từ Packagist; `composer require hitechcloud/paymenter-core` dùng được.
- Quy trình phát hành tự đăng/cập nhật gói trên Packagist.

## [0.1.0] - 2026-12-27

### Thêm
- BaseServer (server extension Paymenter), listener gia hạn, lệnh `hitechcloud:import`, bộ dựng extension kèm autoloader, bộ kiểm thử dùng chung.
