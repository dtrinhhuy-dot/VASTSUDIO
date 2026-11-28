# VAST STUDIO — THƯƠNG HIỆU THỜI TRANG STREETWEAR & HỆ THỐNG QUẢN TRỊ (CHUẨN KIẾN TRÚC MVC)

Hệ thống website thương mại điện tử **VAST STUDIO** gồm storefront và trang quản trị PHP theo MVC. Một front controller trong `MVC/` điều phối các URL, còn giao diện nằm trong `MVC/views`; giỏ hàng dùng LocalStorage, đơn đặt hàng được lưu vào MySQL để admin xử lý.

Hệ thống bao gồm đầy đủ **Giao diện Khách hàng (Storefront: Trang chủ, Danh sách sản phẩm, Chi tiết sản phẩm, Tra cứu đơn hàng, Giới thiệu, Liên hệ Showroom, Giỏ hàng, Yêu thích)** và **Giao diện Quản trị (Admin Portal)**.

---

## 🌐 CÁC TRANG CHÍNH TRONG HỆ THỐNG

| Trang | URL (được MVC router xử lý) | Mô tả chi tiết |
|---|---|---|
| **Trang Chủ** | `index.php` | Giao diện thời trang streetwear: Hero section, Phân loại danh mục, BST mùa mới, Top bán chạy, Sản phẩm mới, Lookbook, Đánh giá, Giỏ hàng drawer, Wishlist drawer. |
| **Trang Danh Sách Sản Phẩm** | `products.php` | Danh mục sản phẩm chuyên sâu: Lọc theo Danh mục, Bộ sưu tập, Kích cỡ (Size), Gam màu, Khoảng giá slider, Sắp xếp (Bán chạy, Mới nhất, Giá tăng/giảm), Đổi chế độ xem (Lưới 4 cột, 3 cột, Danh sách). |
| **Trang Chi Tiết Sản Phẩm** | `product-detail.php` | Trang chi tiết chuẩn SEO: Gallery ảnh góc chụp, chọn màu/size, thông số kỹ thuật (GSM, cotton dệt thoi), hướng dẫn bảo quản, đánh giá có sao và gợi ý phối đồ (Complete The Look). |
| **Trang Tra Cứu Đơn Hàng** | `order-tracking.php` | Tra cứu theo Mã đơn (`VAST-xxxx`) hoặc SĐT: Timeline 4 giai đoạn trực quan, chi tiết kiện hàng, thanh toán, hủy đơn khi còn chờ xử lý. |
| **Trang Giới Thiệu** | `about.php` | Câu chuyện thương hiệu VAST STUDIO, triết lý thiết kế tối giản, 4 trụ cột chất liệu và cột mốc phát triển. |
| **Trang Liên Hệ & Showroom** | `contact.php` | Địa chỉ 2 showroom Flagship tại Hà Nội & TP.HCM, giờ mở cửa, form liên hệ gửi tin nhắn CSKH trực tuyến. |
| **Trang Quản Trị** | `admin.php` | MVC thuần PHP: Dashboard, CRUD sản phẩm, trạng thái/chi tiết đơn hàng, bộ sưu tập, khách hàng, voucher và cài đặt shop. |

---

## 🏛️ CẤU TRÚC THƯ MỤC DỰ ÁN

```
d:\vaststudio\
├── .htaccess                   # Rewrite URL tới MVC/router.php trên Apache
├── MVC\
│   ├── controllers\
│   │   ├── FrontController.php # [C] Điều phối các trang
│   │   ├── CheckoutController.php # [C] API tạo đơn và tra cứu trạng thái
│   │   ├── AdminPageController.php # [C] Chuẩn bị trang quản trị
│   │   └── AdminController.php # [C] Xử lý thao tác quản trị
│   ├── router.php              # Router cho PHP built-in server
│   ├── models\
│   │   ├── AdminStoreModel.php # [M] Truy vấn dữ liệu quản trị MySQL
│   │   └── StoreOrderModel.php # [M] Lưu đơn hàng, giữ tồn kho, trạng thái thanh toán
│   └── views\
│       ├── admin.php           # [V] Giao diện quản trị PHP
│       ├── admin-login.php     # [V] Giao diện đăng nhập quản trị
│       ├── admin-error.php     # [V] Lỗi kết nối database
│       ├── partials\           # [V] Header/footer dùng chung
│       │   ├── header.php
│       │   └── footer.php
│       └── storefront\         # [V] Giao diện các trang cửa hàng
│           ├── index.php
│           ├── products.php
│           ├── product-detail.php
│           ├── order-tracking.php
│           ├── about.php
│           ├── contact.php
│           ├── auth.php
│           └── checkout.php
├── includes\
│   ├── config.php              # Cấu hình và helpers
│   └── database.php            # Kết nối PDO
├── database\
│   ├── schema.sql              # Schema MySQL
│   ├── setup.php               # Khởi tạo database/schema
│   └── create-admin.php        # CLI tạo tài khoản role admin
├── css\
│   ├── styles.css              # Design System, Theme Dark/Light, Tokens toàn cục
│   └── storefront.css          # Giao diện Trang chủ, PDP, Tracking, Giỏ hàng, Wishlist, Floating widgets
│
├── js\
│   ├── icons.js                # Thư viện Vector Icons SVG tích hợp sẵn
│   ├── storefront.js           # [C/V] Điều khiển tương tác toàn bộ Storefront (PDP, Cart, Wishlist, Tracking)
│   │
│   ├── models\                 # [M] - MODEL LAYER: Quản lý dữ liệu & nghiệp vụ
│   │   └── StoreModel.js       # Quản lý Sản phẩm, Giỏ hàng, Wishlist, Đơn hàng, Đánh giá, Voucher, LocalStorage
│   │
├── server.js                   # Khởi chạy PHP development server
├── package.json                # Cấu hình dự án & Scripts
└── README.md                   # Tài liệu hướng dẫn
```

---

## 🔄 DỮ LIỆU STOREFRONT VÀ ADMIN

1. **Quản trị viên thao tác trên `admin.php`**:
   - Sản phẩm, đơn hàng, bộ sưu tập, khách hàng, voucher và cài đặt được đọc/ghi vào MySQL.
   - Admin kiểm tra giao dịch và bấm **Xác nhận đã nhận tiền** để cập nhật trạng thái thanh toán; màn hình checkout chỉ chuyển sang hoàn tất sau xác nhận này.
   - Mỗi thao tác gửi biểu mẫu lên PHP và tải lại trang; trang quản trị không nạp JavaScript.
2. **Storefront**:
   - Đơn hàng được tạo kèm mã `VAST-XXXX` (VD: `VAST-9826`).
   - Máy chủ giữ hàng khi nhận đơn; số lượt bán chỉ tăng sau khi admin xác nhận thanh toán.
   - Khách tra cứu tại `order-tracking.php`; trạng thái thanh toán được làm mới từ máy chủ bằng mã đơn và số điện thoại.
   - Khi khách đặt hàng, máy chủ kiểm tra giá và tồn kho trong MySQL rồi lưu đơn cùng các sản phẩm. Thanh toán QR vẫn cần admin đối soát thủ công; không có tích hợp ngân hàng tự động.
   - Thông tin tài khoản QR đang được cấu hình sẵn trong giao diện; cần xác minh đúng tài khoản trước khi nhận thanh toán thực tế.
3. **Mã giảm giá (Coupons)**:
   - Các mã ưu đãi: `VASTWELCOME` (giảm 100k), `FREESHIP` (freeship 300k), `SUMMER50K` (-50k), `VIPMEMBER` (giảm 15%) áp dụng tức thì tại giỏ hàng.

---

## 🚀 HƯỚNG DẪN KHỞI CHẠY HỆ THỐNG

### Cách 1: Khởi chạy bằng Node.js Server (Khuyên dùng)
Mở Command Prompt và chạy:
```cmd
cd /d C:\laragon\www\vaststudio
php database\setup.php
npm start
```
- Bật MySQL trong Laragon trước. `setup.php` sẽ tạo schema trên database mới hoặc nhận diện database cũ và giữ nguyên các bảng/dữ liệu hiện có.
- Truy cập từ `localhost`/`127.0.0.1` không cần đăng nhập. Khi truy cập từ máy khác, tạo tài khoản quản trị bằng cách cấp `ADMIN_INITIAL_PASSWORD` qua môi trường (tối thiểu 12 ký tự), sau đó chạy `php database/create-admin.php "VAST Admin" admin@example.com`. Tài khoản không có role `admin` không thể vào trang quản trị.
- Có thể cấu hình kết nối qua `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` (mặc định: `127.0.0.1:3306`, `vaststudio`, `root`, mật khẩu rỗng).
- **Trang chủ Khách hàng**: [http://localhost:3000](http://localhost:3000)
- **Trang danh sách sản phẩm**: [http://localhost:3000/products.php](http://localhost:3000/products.php)
- **Trang chi tiết sản phẩm**: [http://localhost:3000/product-detail.php?id=PRD-001](http://localhost:3000/product-detail.php?id=PRD-001)
- **Trang tra cứu đơn hàng**: [http://localhost:3000/order-tracking.php](http://localhost:3000/order-tracking.php)
- **Trang giới thiệu thương hiệu**: [http://localhost:3000/about.php](http://localhost:3000/about.php)
- **Trang liên hệ & Showroom**: [http://localhost:3000/contact.php](http://localhost:3000/contact.php)
- **Trang quản trị Admin**: [http://localhost:3000/admin.php](http://localhost:3000/admin.php)

### Cách 2: Chạy bằng Laragon/Apache
- Đặt dự án trong thư mục web Laragon và bật Apache cùng MySQL.
- Truy cập `http://localhost/vaststudio/`. File `.htaccess` chuyển URL trang qua `MVC/router.php`.
- Các URL storefront và admin vẫn dùng dạng `.php`, nhưng được router xử lý; không cần file PHP entrypoint nằm ở thư mục gốc.

---

© 2026 **VAST STUDIO**. Redefining Modern Streetwear & Minimalist Aesthetics.
