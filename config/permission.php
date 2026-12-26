<?php

return [
    'backend_access' => [
        'label' => 'Truy cập backend',
        'super_admin_only' => false,
    ],
    'dashboard' => [
        'label' => 'Dashboard',
        'super_admin_only' => false,
    ],
    'category' => [
        'label' => 'Danh mục',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'post' => [
        'label' => 'Bài viết',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
            'clone' => 'Nhân bản',
            'import' => 'Import từ URL',
        ],
        'super_admin_only' => false,
    ],
    'investment_guide' => [
        'label' => 'Cẩm nang đầu tư',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
            'clone' => 'Nhân bản',
            'import' => 'Import từ URL',
        ],
        'super_admin_only' => false,
    ],
    'legal_document' => [
        'label' => 'Văn bản pháp lý',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'popup' => [
        'label' => 'Popup',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'vr_tour' => [
        'label' => 'Vrtour',
        'items' => [
            'distribution' => 'Phân phối QR & Embed',
            "history" => "Lịch sử phiên bản",
            "edit-hotspot" => "Kéo thả vrtour",
            "approval" => "Quản lý duyệt vrtour",
            'skin' => 'Sửa skin',
            'hotspot' => 'Sửa hotspot',
            'content' => 'Sửa nội dung',
        ],
        'super_admin_only' => false,
    ],
    'guest' => [
        'label' => 'Người dùng',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'contact' => [
        'label' => 'Liên hệ',
        'items' => [
            'edit' => 'Cập nhật trạng thái',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'reports' => [
        'label' => 'Phân tích hành vi NĐT',
        'super_admin_only' => false,
    ],
    'bi_analytics' => [
        'label' => 'Báo cáo & BI',
        'items' => [
            'bi_dashboard' => 'Phân tích đầu tư (BI)',
            'periodic_reports' => 'Báo cáo định kỳ',
            'kpi_alerts' => 'Cấu hình KPI & Cảnh báo',
            'system_health' => 'Giám sát hệ thống & SLA',
        ],
        'super_admin_only' => false,
    ],
    'map' => [
        'label' => 'Bản đồ số',
        'items' => [
            'map_layer' => 'Quản lý Layer',
            'map_monitor' => 'Giám sát Layer',
        ],
        'super_admin_only' => false,
    ],
    'menu' => [
        'label' => 'Menu',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'project' => [
        'label' => 'Dự án',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
            'clone' => 'Nhân bản',
        ],
        'super_admin_only' => false,
    ],
    'file_manager' => [
        'label' => 'Quản lý file'
    ],
    'user' => [
        'label' => 'User',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'group' => [
        'label' => 'User Group',
        'items' => [
            'add' => 'Thêm',
            'edit' => 'Sửa',
            'delete' => 'Xóa',
        ],
        'super_admin_only' => false,
    ],
    'setting' => [
        'label' => 'Setting',
        'items' => [
            'general' => 'Cài đặt chung',
            'seo' => 'Cài đặt SEO',
            'social' => 'Cài đặt mạng xã hội',
            'progress_template' => 'Bộ mốc tiến độ mặc định',
        ],
        'super_admin_only' => true,
    ],
    'chatbot_management' => [
        'label' => 'Cấu hình Chatbot',
        'items' => [
            'overview' => 'Tổng quan',
            'basic' => 'Cài đặt Cơ bản',
            'sync' => 'Đồng bộ Trí thức',
            'knowledge' => 'Tài liệu nội bộ',
            'usage' => 'Token & chi phí',
            'webhooks' => 'Webhook nhận vào',
            'prompts' => 'Kịch bản',
            'blacklist' => 'Rào chắn',
            'sessions' => 'Lịch sử & Insight',
            'page_scenarios' => 'Kịch bản theo trang',
            'quality' => 'Chất lượng trả lời',
            'weekly_reports' => 'Báo cáo tuần LĐ',
            'citations' => 'Nguồn trích dẫn',
            'model_cycle' => 'Chu kỳ cải tiến & Model',
            'procedures' => 'Kho thủ tục HC',
            'config_history' => 'Lịch sử & Bản nháp',
            'alert_emails' => 'Email cảnh báo AI',
        ],
        'super_admin_only' => false,
    ]
];
