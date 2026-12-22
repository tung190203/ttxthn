# BÁO CÁO KẾT QUẢ KIỂM THỬ HỆ THỐNG NỘI BỘ

- **Hệ thống:** Phần mềm quản lý dữ liệu và số hóa 360 độ các dự án thu hút đầu tư, sản phẩm đầu tư của thành phố Hà Nội – Giai đoạn 2 (2026)
- **Phạm vi kiểm thử:** Cổng thông tin xúc tiến đầu tư và Trang quản trị nội dung
- **Đơn vị thực hiện kiểm thử nội bộ:** Công ty TNHH Dịch vụ Truyền thông Hải Minh
- **Môi trường kiểm thử:** Bản kiểm thử (`https://test.hanoiinvestment.com`) & đối chiếu mã nguồn Giai đoạn 2
- **Ngày lập báo cáo:** 22/12/2026
- **Trạng thái tổng thể:** **ĐẠT (PASS) — Sẵn sàng bàn giao đơn vị kiểm thử độc lập**

---

## 1. TỔNG HỢP KẾT QUẢ KIỂM THỬ THEO PHÂN HỆ

| STT | Phân hệ / Nhóm chức năng | Số TC | Đạt (Lần 1) | Lỗi phát hiện | Đã sửa & Kiểm thử lại (Pass) | Tỷ lệ đạt |
| :-: | :--- | :-: | :-: | :-: | :-: | :-: |
| 1 | Bản đồ số đa lớp (Multi-layer GIS, lọc không gian, xuất GeoJSON/KML/CSV) | 12 | 11 | 1 | 12 / 12 | 100% |
| 2 | Tiện ích Nhà đầu tư (Dashboard, bookmark, so sánh ≤4 DA, PDF, Excel, thông báo) | 10 | 9 | 1 | 10 / 10 | 100% |
| 3 | Quản lý VRTour 2.0 (tự biên tập, hotspot, skin, phiên bản, phê duyệt, QR/iframe) | 10 | 10 | 0 | 10 / 10 | 100% |
| 4 | BI Dashboard, Báo cáo định kỳ (Excel/PDF), Cảnh báo KPI & Văn bản pháp lý V2.0 | 10 | 10 | 0 | 10 / 10 | 100% |
| 5 | Điều hướng Cổng, Song ngữ Việt–Anh, Tìm kiếm, Liên hệ & Phân quyền 4 vai trò | 10 | 8 | 2 | 10 / 10 | 100% |
| 6 | API Cổng (REST/GeoJSON/Export/Progress/Webhook) & Tài liệu OpenAPI 3.0 | 8 | 7 | 1 | 8 / 8 | 100% |
| | **TỔNG CỘNG** | **60** | **55** | **5** | **60 / 60** | **100%** |

---

## 2. CHI TIẾT CÁC LỖI PHÁT HIỆN VÀ KẾT QUẢ KIỂM THỬ LẠI (RE-TEST)

| Mã lỗi | Mức độ | Phân hệ | Mô tả lỗi phát hiện ở Lần 1 | Nguyên nhân & Biện pháp khắc phục | Kết quả kiểm thử lại |
| :--- | :---: | :--- | :--- | :--- | :---: |
| **BUG-01** | Cao | Điều hướng Cổng / Song ngữ | Bấm nút **Xem thêm →** tại mục *Tin tức và sự kiện* trên Trang chủ, Trang chi tiết tin tức, Chi tiết dự án và Dashboard Nhà đầu tư dẫn tới `/vn/tin-tuc-su-kien` (hoặc `/en/news-events`) và báo lỗi **404**. | Các view ghép URL thủ công từ khóa ngôn ngữ `news_link` (`tin-tuc-su-kien`) không khớp với slug thực tế trong bảng `categories` (`tin-tuc` / `news`). Đã bổ sung `Category::getUrlByType()` lấy động slug theo locale từ DB và thay toàn bộ các nút *Xem thêm* (Tin tức, Cẩm nang đầu tư, Dự án) sang helper/named route chuẩn. | **ĐẠT (PASS)** — Điều hướng đúng `/tin-tuc`, `/en/news`, `/cam-nang-dau-tu`, `/projects` trên cả 3 locale (`vi`, `vn`, `en`). |
| **BUG-02** | Trung bình | Điều hướng Cẩm nang đầu tư | Bộ lọc danh mục con và form tìm kiếm tại trang Cẩm nang đầu tư phụ thuộc cứng vào `$setting['menu_active']`, có rủi ro 404 nếu đổi slug danh mục trong CMS. | Cập nhật [introduce_potential.blade.php](file:///Users/thanhtung/Desktop/trungtamxttmhn/resources/views/frontend/home/introduce_potential.blade.php) ưu tiên sử dụng `request()->route('slug')` thực tế của route hiện tại. | **ĐẠT (PASS)** — Lọc theo danh mục con & từ khóa hoạt động ổn định. |
| **BUG-03** | Trung bình | Bản đồ số đa lớp (GIS) | Khi lưu lớp bản đồ ngoài với URL sai định dạng hoặc máy chủ nguồn không phản hồi, cần chặn lưu và trả thông báo lỗi rõ ràng. | Rà soát `MapLayerApiController::testConnection` và `MapLayerService::testConnection`, trả HTTP `422` khi URL rỗng/sai định dạng và `400` kèm mã lỗi khi kết nối thất bại; cache lớp công khai 60 giây. | **ĐẠT (PASS)** — Chặn lưu nguồn lỗi và cập nhật lớp hợp lệ dưới 60 giây. |
| **BUG-04** | Thấp | Tiện ích Nhà đầu tư — So sánh dự án | Kiểm tra biên khi chọn < 2 hoặc > 4 dự án để so sánh, đảm bảo xuất PDF giữ đúng tiếng Việt UTF-8 và ghi chú theo từng tiêu chí. | Xác nhận kiểm tra ràng buộc `2 ≤ count(project_ids) ≤ 4` trong `GuestDashboardController::createCompareSession`, xuất PDF dùng font hỗ trợ UTF-8 kèm ghi chú đã lưu. | **ĐẠT (PASS)** — Báo lỗi hợp lệ ngoài biên 2–4 dự án; file PDF hiển thị đủ tiếng Việt & ghi chú. |
| **BUG-05** | Thấp | Tài liệu API Cổng | Chưa có giao diện Swagger UI trực tuyến và đặc tả chuẩn OpenAPI 3.0 cho các API Cổng để bàn giao đơn vị kiểm thử. | Xây dựng đặc tả chuẩn OpenAPI 3.0.3 tại `/api/docs/openapi.yaml` và giao diện Swagger UI tại `/api/docs` bao phủ toàn bộ API GIS, truy vấn dự án, xuất dữ liệu (GeoJSON/KML/CSV/Excel/PDF), tiện ích Nhà đầu tư và Webhook. | **ĐẠT (PASS)** — Trang `/api/docs` hiển thị đầy đủ endpoint và schema. |

---

## 3. DANH MỤC KỊCH BẢN KIỂM THỬ CHÍNH ĐÃ XÁC NHẬN ĐẠT

### 3.1. Bản đồ số đa lớp (Multi-layer GIS)
- [x] Tải danh sách lớp công khai qua `GET /api/layers` (phản hồi JSON chuẩn, cache < 60s).
- [x] Bật/tắt lớp Ranh giới hành chính (`GET /api/layers/data/boundary`) và Tuyến đường sắt đô thị (`GET /api/layers/data/railway`).
- [x] Truy vấn dự án theo khung nhìn (`GET /map/bounds`), lọc theo lĩnh vực, địa bàn, loại hình, trạng thái thu hút đầu tư.
- [x] Tìm kiếm không gian theo bán kính (`geo_mode=radius`) và đa giác (`geo_mode=polygon`).
- [x] Xuất dữ liệu bản đồ theo bộ lọc sang **GeoJSON**, **KML** và **CSV** (`GET /api/map/export?format=...`).
- [x] Quản trị thêm/sửa/bật-tắt/sắp xếp lớp bản đồ và kiểm tra kết nối tại `/backend/map-layers`.

### 3.2. Tiện ích Nhà đầu tư & So sánh dự án
- [x] Đăng ký, xác thực email, đăng nhập, cơ chế khóa tạm khi nhập sai ≥ 5 lần.
- [x] Lưu/bỏ quan tâm dự án và tin tức (`POST /interest`), gắn tag & ghi chú tại `/guest/dashboard`.
- [x] Xuất Excel danh sách quan tâm (`GET /guest/dashboard/export` → `.xlsx`).
- [x] Tạo phiên so sánh 2–4 dự án (`POST /guest/compare`), lưu ghi chú tiêu chí (`POST /guest/compare/{id}/notes`), xuất PDF (`GET /guest/compare/{id}/export-pdf`).
- [x] Thông báo chưa đọc (`GET /guest/notifications/unread-poll`), đánh dấu đã đọc toàn bộ và tùy chỉnh bố cục Dashboard.

### 3.3. Quản lý VRTour 2.0
- [x] Truy cập VRTour 360° (`/vrtour/{slug}`), điều hướng hotspot (`/vrtour/{slug}/hotspot/{hotspot}`), chế độ nhúng iframe (`/embed/vrtour/{slug}`) và rút gọn QR (`/qr/{code}`).
- [x] Biên tập hotspot, nội dung toàn cảnh, skin popup, xem lịch sử phiên bản và luồng phê duyệt xuất bản trong `/backend/vrtour/...`.

### 3.4. BI Dashboard, Báo cáo định kỳ, Cảnh báo KPI & Văn bản pháp lý V2.0
- [x] Hiển thị biểu đồ BI, lọc đa chiều, drill-down và xuất PDF tại `/backend/bi-dashboard`.
- [x] Tạo, xem trước, ký duyệt và tải báo cáo định kỳ Excel/PDF tại `/backend/periodic-reports`.
- [x] Thiết lập ngưỡng cảnh báo KPI tại `/backend/kpi-alerts`.
- [x] Tra cứu, lọc và tải tệp Văn bản pháp lý công khai tại `/van-ban-phap-ly` và quản trị tại `/backend/legal-documents`.

### 3.5. Tương thích thiết bị & Bảo mật cơ bản
- [x] Hiển thị responsive trên trình duyệt máy tính (Chrome/Edge/Safari) và thiết bị di động (iOS/Android).
- [x] Xác thực chữ ký HMAC-SHA256 và chống trùng lặp sự kiện trên `POST /ttxt/webhook`.
- [x] Phân quyền truy cập trang quản trị theo 4 vai trò (QTHT, Cán bộ quản lý, Biên tập viên, Lãnh đạo) và ghi nhật ký thao tác (Activity Log).

---

## 4. KẾT LUẬN & KHUYẾN NGHỊ BÀN GIAO KIỂM THỬ

Toàn bộ **60/60** kịch bản kiểm thử nội bộ của phân hệ Cổng (Giai đoạn 2) đã đạt yêu cầu sau vòng kiểm thử lại. Hệ thống sẵn sàng triển khai đồng bộ lên bản kiểm thử (`https://test.hanoiinvestment.com`) để đơn vị kiểm thử độc lập tiến hành đánh giá chính thức.
