# HƯỚNG DẪN SỬ DỤNG HỆ THỐNG — GIAI ĐOẠN 2 (2026)
## CỔNG THÔNG TIN XÚC TIẾN ĐẦU TƯ VÀ TRANG QUẢN TRỊ NỘI DUNG TP. HÀ NỘI

- **Hệ thống:** Phần mềm quản lý dữ liệu và số hóa 360 độ các dự án thu hút đầu tư, sản phẩm đầu tư của thành phố Hà Nội – Giai đoạn 2 (2026)
- **Phạm vi tài liệu:** Cổng thông tin xúc tiến đầu tư (Nhà đầu tư / Khách) và Trang quản trị nội dung theo từng vai trò (QTHT, Cán bộ quản lý, Biên tập viên, Lãnh đạo)
- **Đơn vị thực hiện:** Công ty TNHH Dịch vụ Truyền thông Hải Minh
- **Địa chỉ truy cập:**
  - Bản chính thức (chỉ xem/đối chiếu): `https://dautuhanoi.hanoi.gov.vn`
  - Bản kiểm thử: `https://test.hanoiinvestment.com`
- **Phiên bản:** 2.0 (Cập nhật Giai đoạn 2 — 22/12/2026)

---

## PHẦN A. HƯỚNG DẪN SỬ DỤNG CHO NHÀ ĐẦU TƯ VÀ KHÁCH (CỔNG THÔNG TIN)

### 1. Tổng quan giao diện & Chuyển đổi ngôn ngữ
- Trang chủ hiển thị Bản đồ số đa lớp tương tác toàn màn hình, khối Dự án trọng điểm, Chính sách & Ưu đãi đầu tư, Tin tức & Sự kiện.
- **Song ngữ Việt – Anh:** Chọn biểu tượng cờ ở góc trên bên phải thanh điều hướng để chuyển giữa tiếng Việt (`/`, `/vn/...`) và tiếng Anh (`/en/...`).
- **Tương thích thiết bị di động:** Giao diện tự động co giãn (responsive) trên trình duyệt điện thoại và máy tính bảng (không cần cài đặt ứng dụng riêng).

### 2. Bản đồ số đa lớp (Multi-layer GIS)
- **Đường dẫn:** `/` (Trang chủ)
- **Thao tác chính:**
  1. **Bật/tắt lớp bản đồ đa lớp:** Mở bảng quản lý lớp (Layer Control) trên bản đồ để bật/tắt các lớp GIS (Ranh giới hành chính phường/xã, Tuyến đường sắt đô thị, các lớp quy hoạch/hạ tầng WMS/WFS/GeoJSON/Tile được cấu hình từ quản trị).
  2. **Tìm kiếm & lọc dự án:** Nhấn vào thanh tìm kiếm hoặc nút **Bộ lọc** để mở rộng bộ lọc đa điều kiện và chuyển đổi giữa tab **Tìm kiếm dự án** và **Sản phẩm khu công nghiệp**; lọc theo từ khóa, địa bàn (phường/xã), lĩnh vực, hình thức đầu tư, quy mô vốn/giá thuê.
  3. **Tìm kiếm không gian:** Chọn công cụ khoanh vùng theo **Bán kính (Radius)** hoặc **Đa giác (Polygon)** để liệt kê nhanh các dự án nằm trong khu vực quan tâm.
  4. **Xuất dữ liệu bản đồ:** Nhấn nút **Xuất dữ liệu** trên thanh công cụ bản đồ để tải danh sách dự án theo bộ lọc hiện tại dưới định dạng **GeoJSON**, **KML** (mở trực tiếp trên Google Earth / QGIS) hoặc **CSV**.

### 3. Tra cứu Dự án, Tiến độ & Trải nghiệm VRTour 360°
- **Danh sách dự án:** `/projects` (lọc theo trạng thái, địa bàn, lĩnh vực, từ khóa).
- **Chi tiết dự án:** `/project-detail/{slug}` hiển thị thông tin tổng quan, tọa độ, tài liệu đính kèm, tiến độ thực hiện theo các mốc đã xuất bản, cẩm nang & tin tức liên quan.
- **Trải nghiệm VRTour 360°:** Nhấn **Tham quan 360°** để mở không gian thực tế ảo (`/vrtour/{slug}`), tương tác trực tiếp các điểm **Hotspot** lô đất/khu chức năng, xem thông số từng lô, quét mã **QR** hoặc lấy mã nhúng **iframe** (`/embed/vrtour/{slug}`).

### 4. Đăng ký, Đăng nhập & Bảo mật tài khoản Nhà đầu tư
- **Đăng ký tài khoản:** Nhấn biểu tượng tài khoản trên header → chọn **Đăng ký** (hỗ trợ tài khoản Cá nhân, Tổ chức, FDI; mật khẩu tối thiểu 8 ký tự gồm chữ hoa, chữ thường, chữ số và ký tự đặc biệt; tích đồng ý thông báo bảo vệ dữ liệu cá nhân) hoặc **Đăng nhập bằng Google**.
- **Xác thực email:** Sau khi đăng ký, hệ thống gửi email kích hoạt. Tài khoản Tổ chức có thể được QTHT phê duyệt xác thực nâng cao.
- **Cơ chế bảo vệ đăng nhập:** Hệ thống tự động khóa tạm tài khoản khi đăng nhập sai từ **5 lần** trở lên hoặc phát hiện bất thường. Liên hệ đầu mối QTHT để mở khóa.

### 5. Tiện ích Nhà đầu tư — Dashboard, Lưu quan tâm & Thông báo
- **Đường dẫn:** `/guest/dashboard` *(yêu cầu đăng nhập tài khoản Nhà đầu tư)*.
- **Lưu dự án / tin tức quan tâm:** Nhấn biểu tượng trái tim (♥) trên thẻ dự án hoặc bài viết để lưu vào danh sách cá nhân.
- **Gắn thẻ (Tag) & Ghi chú:** Trong Dashboard, nhấn **Ghi chú & Phân loại** trên từng mục để gắn nhãn ưu tiên và lưu nhận xét riêng.
- **Xuất danh sách quan tâm ra Excel:** Nhấn nút **Xuất Excel** (`/guest/dashboard/export`) để tải tệp `danh-sach-quan-tam.xlsx`.
- **Tùy chỉnh bố cục & Thông báo:** Kéo thả sắp xếp khối hiển thị trên Dashboard; bật/tắt thông báo qua email hoặc thông báo đẩy trình duyệt (Browser Push) khi có dự án/chính sách mới cập nhật.

### 6. So sánh dự án (tối đa 04 dự án) & Xuất PDF
- **Bước 1:** Truy cập `/guest/dashboard` → tích chọn từ **2 đến tối đa 04 dự án** trong danh sách quan tâm → nhấn **So sánh dự án**.
- **Bước 2:** Hệ thống tạo phiên so sánh tại `/guest/compare/{id}`, hiển thị bảng đối chiếu song song theo **12 tiêu chí**: (1) Địa bàn (Phường/Xã), (2) Lĩnh vực / Ngành nghề, (3) Hình thức đầu tư, (4) Trạng thái thu hút đầu tư, (5) Quy mô diện tích, (6) Tổng vốn đầu tư / Đơn giá, (7) Tỷ lệ lấp đầy, (8) Vị trí & Tọa độ bản đồ, (9) Tiến độ thực hiện, (10) Hạ tầng & Ưu thế kết nối, (11) Văn bản pháp lý & Hồ sơ đính kèm, (12) Trải nghiệm VRTour 360°.
- **Bước 3:** Nhập **tên phiên so sánh** và **ghi chú đánh giá** theo từng tiêu chí cho từng dự án → nhấn **Lưu ghi chú**.
- **Bước 4:** Nhấn **Xuất PDF** (`/guest/compare/{id}/export-pdf`) để tải báo cáo so sánh đầy đủ (`SoSanhDuAn_YYYYMMDDHHmm.pdf`).

### 7. Văn bản pháp lý V2.0, Cẩm nang đầu tư, Tin tức & Liên hệ
- **Văn bản pháp lý V2.0:** `/van-ban-phap-ly` — lọc theo loại văn bản, cơ quan ban hành, hiệu lực, từ khóa; xem chi tiết `/van-ban-phap-ly/{slug}` và tải tệp đính kèm.
- **Cẩm nang đầu tư:** `/cam-nang-dau-tu` (EN: `/en/investment-guide`) — tra cứu chính sách ưu đãi, quy trình thủ tục đầu tư.
- **Tin tức & Sự kiện:** `/tin-tuc` (EN: `/en/news`) — xem tin tức xúc tiến đầu tư mới nhất.
- **Liên hệ:** `/lien-he` (EN: `/en/contact`) — gửi yêu cầu hỗ trợ (có chống gửi trùng và giới hạn tần suất).

---

## PHẦN B. HƯỚNG DẪN QUẢN TRỊ HỆ THỐNG THEO TỪNG VAI TRÒ

Trang quản trị nội dung truy cập tại đường dẫn `/backend` (đăng nhập bằng tài khoản quản trị được cấp).

### 1. Ma trận phân quyền theo 4 vai trò

| Chức năng quản trị | Biên tập viên (BTV) | Cán bộ quản lý (QL) | Lãnh đạo (LĐ) | Quản trị hệ thống (QTHT) |
| :--- | :---: | :---: | :---: | :---: |
| Nhập/sửa Dự án, Tin tức, Cẩm nang, Văn bản pháp lý (bản nháp) | ✓ | ✓ | Xem | ✓ |
| Biên tập VRTour 2.0 (Hotspot, nội dung, skin, phiên bản) | ✓ | ✓ | Xem | ✓ |
| Phê duyệt / Xuất bản / Từ chối nội dung & VRTour | — | ✓ | ✓ (hàng loạt) | ✓ |
| Xem BI Dashboard & Xuất PDF | — | ✓ | ✓ | ✓ |
| Lập, ký duyệt & tải Báo cáo định kỳ (Excel/PDF) | — | ✓ | ✓ | ✓ |
| Cấu hình Cảnh báo KPI | — | ✓ | Xem | ✓ |
| Quản lý lớp Bản đồ đa lớp (GIS) & Kiểm tra kết nối | Xem/Gán dự án | ✓ | Xem | ✓ |
| Quản lý tài khoản Nhà đầu tư (duyệt/khóa/mở khóa) | — | Xem | — | ✓ |
| Quản lý người dùng nội bộ, Phân quyền, Nhật ký, Cấu hình | — | — | — | ✓ |

### 2. Hướng dẫn cho Biên tập viên (BTV)
1. **Quản lý Dự án (`/backend/projects`):**
   - Tạo mới hoặc chỉnh sửa dự án song ngữ (Việt/Anh), nhập tọa độ (lat/lng), ranh giới/tuyến đường sắt, diện tích, quy mô vốn, tài liệu đính kèm và **Tiến độ dự án** theo mốc.
   - Mọi chỉnh sửa trên dự án đã công bố được lưu ở trạng thái **Chờ duyệt (`pending` / bản nháp `draft`)**, chỉ hiển thị ra Cổng sau khi được Cán bộ quản lý/Lãnh đạo phê duyệt.
2. **Biên tập VRTour 2.0 (`/backend/vrtour/...`):**
   - Quản lý điểm **Hotspot** trên toàn cảnh 360° (cập nhật thông tin lô đất, trạng thái, hình ảnh).
   - Biên tập **Nội dung toàn cảnh** và **Giao diện/Skin popup**.
   - Xem **Lịch sử phiên bản** để đối chiếu hoặc khôi phục khi cần.
   - Sinh **mã QR rút gọn** và **mã nhúng iframe** phục vụ chia sẻ đa kênh.
3. **Quản lý Văn bản pháp lý V2.0 (`/backend/legal-documents`):**
   - Nhập số ký hiệu, ngày ban hành, hiệu lực, cơ quan ban hành, phân loại văn bản, đính kèm tệp PDF/DOCX và gửi duyệt.
4. **Quản lý Tin tức & Cẩm nang đầu tư (`/backend/post`, `/backend/investment-guide`):**
   - Soạn thảo bài viết song ngữ, hẹn lịch xuất bản (`published_at`), gắn liên kết với dự án liên quan.

### 3. Hướng dẫn cho Cán bộ quản lý (QL)
1. **Phê duyệt & Xuất bản nội dung:**
   - Thanh menu trái hiển thị **số lượng bản ghi đang chờ duyệt** (Dự án, VRTour, Văn bản pháp lý, Tin tức, Cẩm nang, Danh mục, Menu, Popup, Liên hệ chưa xử lý).
   - Mở chi tiết bản ghi, đối chiếu nội dung thay đổi → chọn **Phê duyệt (Approve)** để xuất bản ra Cổng hoặc **Từ chối (Reject)** kèm lý do gửi lại BTV.
2. **BI Dashboard & Phân tích đầu tư (`/backend/bi-dashboard`):**
   - Theo dõi biểu đồ tổng hợp số lượng dự án, quy mô vốn, tỷ lệ lấp đầy, hành vi quan tâm của nhà đầu tư; bấm vào từng cột/biểu đồ để xem **drill-down** danh sách dự án chi tiết.
   - Nhấn **Xuất PDF** (`/backend/bi-dashboard/export-pdf`) để xuất báo cáo nhanh.
3. **Báo cáo định kỳ (`/backend/periodic-reports`):**
   - Chọn kỳ báo cáo (tháng/quý/năm), xem trước (`/preview`), nhấn **Tạo báo cáo**, xác nhận/ký duyệt (`/sign`), tải tệp **Excel** hoặc **PDF**; thiết lập lịch tạo báo cáo tự động.
4. **Cảnh báo KPI (`/backend/kpi-alerts`):**
   - Thiết lập ngưỡng chỉ tiêu (số dự án cập nhật, tỷ lệ phản hồi liên hệ, tiến độ số hóa...) và bật thông báo khi vượt/dưới ngưỡng.
5. **Xử lý Liên hệ (`/backend/contact`):**
   - Xem danh sách liên hệ của nhà đầu tư, đánh dấu đã xử lý (đơn lẻ hoặc hàng loạt), xuất danh sách Excel.

### 4. Hướng dẫn cho Lãnh đạo (LĐ)
- **Dashboard BI tổng hợp (`/backend/bi-dashboard`):** Giám sát bức tranh tổng thể thu hút đầu tư toàn thành phố theo thời gian thực, tùy biến bộ lọc thời gian/địa bàn/lĩnh vực.
- **Phê duyệt hàng loạt:** Xem nhanh các hồ sơ dự án/VRTour đã qua kiểm tra của Cán bộ quản lý và duyệt xuất bản hàng loạt.
- **Báo cáo & Trợ lý ảo:** Tải các báo cáo định kỳ định dạng PDF/Excel; theo dõi báo cáo tóm tắt chất lượng hội thoại của phân hệ Trợ lý ảo.

### 5. Hướng dẫn cho Quản trị hệ thống (QTHT)
1. **Quản lý Lớp bản đồ đa lớp (`/backend/map-layers`):**
   - Thêm mới lớp bản đồ (hỗ trợ `GeoJSON`, `WMS`, `WFS`, `Tile`, `KML`), nhập URL endpoint hoặc tải tệp lên.
   - Nhấn **Kiểm tra kết nối (Test Connection)** trước khi lưu — hệ thống tự kiểm tra nguồn và báo số lượng feature/tile hợp lệ hoặc mã lỗi.
   - Bật/tắt hiển thị và kéo thả sắp xếp thứ tự lớp (`display_order`) — thay đổi phản ánh ra bản đồ Cổng trong vòng dưới 60 giây.
2. **Quản lý Người dùng & Phân quyền (`/backend/user`, `/backend/group`):**
   - Tạo tài khoản cán bộ, gán nhóm vai trò (QTHT, QL, BTV, LĐ), khóa/mở khóa hoặc đặt lại mật khẩu.
3. **Quản lý Tài khoản Nhà đầu tư (`/backend/guest`):**
   - Duyệt xác thực nâng cao cho tài khoản tổ chức, khóa/mở khóa tài khoản bị khóa tạm, đặt lại mật khẩu, xuất danh sách nhà đầu tư ra Excel.
4. **Giám sát hệ thống & Nhật ký (`/backend/system-health`, `/backend/dashboard`):**
   - Theo dõi tình trạng dịch vụ, nguồn bản đồ (`/backend/map-source-monitor`), nhật ký thao tác người dùng (Activity Log) và xuất log kiểm tra.
