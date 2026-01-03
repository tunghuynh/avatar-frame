## Nâng cấp project hiện tại theo yêu cầu

### Yêu cầu chung
- Sử dụng nextjs 16 (latest)
- không xóa bớt table/column trong db, có thể thêm table/col theo nhu cầu
- Clone tất cả chức năng, logic của project hiện tại
- Vẫn phải sử dụng fabric js làm canvas chính
- Làm mới toàn bộ giao diện, style chuyên nghiệp và phù hợp với tool frame avatar
- Không tự động chỉnh sửa DB, chạy migration DB. hãy đưa ra tài liệu và SQL Script để tôi tự thực hiện.
- Bổ sung thêm các chức năng chi tiết như bên dưới

### Yêu cầu chi tiết

#### 1. Module Xác thực & Quản lý người dùng (Authentication & Authorization)

* **Authentication:** Tích hợp **Google OAuth 2.0** cho phép người dùng đăng nhập nhanh.
* **User Roles & Permissions:**
* **Guest (Chưa login):** Chỉ được sử dụng các frame public, không thể tạo/quản lý frame.
* **Authenticated User:**
* Tạo frame mới.
* **Quản lý Frame (Dashboard):** Xem danh sách frame đã tạo.
* **Delete Logic:** Cho phép xóa frame thuộc sở hữu của chính user đó (check `user_id` sở hữu) mà không cần nhập mật khẩu xóa (bypass cơ chế delete password cũ).
* **Visibility Control:** Có nút toggle `Publish/Unpublish`.
* `Unpublish`: Chỉ hiện trong dashboard của user.
* `Publish`: Hiển thị công khai trên trang chủ hoặc danh sách frame.

#### 2. Module Giao diện & Trải nghiệm (UI/UX & Personalization)

* **Layout:**
* **Sidebar/Gallery:** Trong màn hình Editor, hiển thị danh sách các **Public Frames** khác (scroll vô hạn hoặc phân trang) để user đổi frame nhanh mà không cần reload trang.

* **Theme Engine:**
* Hỗ trợ chuyển đổi Theme (Dark/Light mode).
* Cho phép config màu chủ đạo (Primary Color) của UI editor để phù hợp với branding.

* **UX Improvement:** UI phải hiện đại, tối giản, các control (nút bấm, slider) mang phong cách professional editor (giống Canva/Figma style).

#### 3. Core Editor & Xử lý hình ảnh (Canvas Logic)

Yêu cầu sử dụng HTML5 Canvas hoặc các thư viện tương đương (như Fabric.js, Konva.js, Pixi.js).

* **Cấu trúc Đa lớp (Multi-layer Architecture):** Hệ thống cần render theo thứ tự Z-index:
1. **Background Layer:** Lớp nền của frame (nếu có).
2. **User Image Layer:** Ảnh người dùng upload lên.
3. **Foreground Layer:** Lớp khung viền trang trí đè lên trên.

* *Yêu cầu:* Cho phép người dùng thao tác (kéo, thả, zoom, rotate) layer ảnh người dùng nằm kẹp giữa các layer frame.

* **AI Background Removal:** Tích hợp thư viện hoặc API (như `remove.bg` hoặc `@imgly/background-removal` chạy client-side) để tự động tách nền ảnh user upload trước khi đưa vào layer.
* **Image Enhancements:**
* **Filters:** Các bộ lọc màu cơ bản (Grayscale, Sepia, Brightness/Contrast adjustment) áp dụng cho `User Image Layer`.
* **Assets:** Kho Sticker/Emoji có thể kéo thả vào canvas (nằm layer trên cùng).

* **Preview Mode:**
* Toggle button để xem trước kết quả dạng **Mask Hình Tròn** (Circle - CSS `border-radius: 50%`) hoặc **Hình Vuông** (Square).

#### 4. Module Xử lý Animation & Export (Render Engine)

* **Input Support:**
* Hỗ trợ upload frame tĩnh (PNG/JPG).
* Hỗ trợ upload frame động định dạng **.webp** (Animated WebP).

* **Rendering & Export:**
* Sử dụng công nghệ như `ffmpeg.wasm` hoặc thư viện xử lý media client-side để render output.
* **Output Formats:**
* Ảnh tĩnh: .PNG, .JPG.
* Ảnh động/Video: Xuất ra **.MP4**, **.GIF**, và **.WEBP** (giữ nguyên animation của frame gốc kết hợp với ảnh user).

#### 5. Tiện ích mở rộng (Utilities)

* **QR Code Generator:**
* Mỗi frame public sẽ có một Unique URL (Slug/ID).
* Tự động generate mã QR trỏ về URL đó để user tải xuống hoặc share.

