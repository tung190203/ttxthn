<?php

return [
    'prefix_admin' => env('PREFIX_ADMIN', 'backend'),
    'vrtour_base_url' => env('VRTOUR_BASE_URL'),
    'logo' => [
        'lg' => '<b>Pro</b>CMS',
        'mini' => '<b>CMS</b>',
    ],
    'name' => 'ProCMS',
    'version' => '4.0',
    'backend_module' => [
        'contents' => [
            'title' => 'Content',
            'items' => [
                'dashboard' => [
                    'icon' => 'fas fa-tachometer-alt',
                    'route' => 'backend_dashboard',
                    'title' => 'Dashboard',
                ],
                'category' => [
                    'icon' => 'fas fa-th',
                    'route' => 'backend_category',
                    'title' => 'Danh mục',
                ],
                'post' => [
                    'icon' => 'far fa-newspaper',
                    'route' => 'backend_post',
                    'title' => 'Tin tức',
                ],
                'investment_guide' => [
                    'icon' => 'fas fa-book',
                    'route' => 'backend_investment_guide',
                    'title' => 'Cẩm nang đầu tư',
                ],
                'legal_document' => [
                    'icon' => 'fas fa-balance-scale',
                    'route' => 'backend_legal_document_index',
                    'title' => 'Văn bản pháp lý',
                ],
                'menu' => [
                    'icon' => 'fas fa-bars',
                    'route' => 'backend_menu',
                    'title' => 'Navigation',
                ],
                'project' => [
                    'icon' => 'fas fa-project-diagram',
                    'route' => 'backend_project',
                    'title' => 'Dự án',
                ],
                'popup' => [
                    'icon' => 'fas fa-window-restore',
                    'route' => 'backend_popup',
                    'title' => 'Popup',
                ],
                'guest' => [
                    'icon' => 'fas fa-user',
                    'route' => 'backend_guest',
                    'title' => 'Người dùng',
                ],
                'contact' => [
                    'icon' => 'fas fa-envelope',
                    'route' => 'backend_contact',
                    'title' => 'Liên hệ',
                ],
                'reports' => [
                    'icon' => 'fas fa-chart-pie',
                    'route' => 'backend.reports.investor_behavior',
                    'title' => 'Phân tích hành vi NĐT',
                ],
                'bi_analytics' => [
                    'icon' => 'fas fa-chart-area',
                    'title' => 'Báo cáo & BI',
                    'items' => [
                        'bi_dashboard' => [
                            'title' => 'Phân tích đầu tư (BI)',
                            'route' => 'backend_bi_dashboard',
                        ],
                        'periodic_reports' => [
                            'title' => 'Báo cáo định kỳ',
                            'route' => 'backend_periodic_reports_index',
                        ],
                        'kpi_alerts' => [
                            'title' => 'Cấu hình KPI & Cảnh báo',
                            'route' => 'backend_kpi_alerts_index',
                        ],
                        'system_health' => [
                            'title' => 'Giám sát hệ thống & SLA',
                            'route' => 'backend_system_health_index',
                        ],
                    ],
                ],
                'map' => [
                    'icon' => 'fas fa-map-marked-alt',
                    'title' => 'Bản đồ số',
                    'items' => [
                        'map_layer' => [
                            'title' => 'Quản lý Layer',
                            'route' => 'backend_map_layer',
                        ],
                        'map_monitor' => [
                            'title' => 'Giám sát Layer',
                            'route' => 'backend_map_monitor',
                        ],
                    ],
                ],
               'vr_tour' => [
                   'icon' => 'fas fa-vr-cardboard',
                   'title' => 'VrTour',
                   'items' => [
                        'distribution' => [
                            'title' => 'Phân phối QR & Embed',
                            'route' => 'backend_vrtour_distribution_index',
                        ],
                        'edit-hotspot' => [
                            'title' => 'Kéo thả vrtour',
                            'route' => 'backend_vrtour_edit_hotspot_index',
                        ],
                        'history' => [
                            'title' => 'Lịch sử phiên bản',
                            'route' => 'backend_vrtour_history_index',
                        ],
                        'approval' => [
                            'title' => 'Quản lý duyệt vrtour',
                            'route' => 'backend_vrtour_approval_index',
                        ],
                       'skin' => [
                           'title' => 'Skin(Nội dung popup)',
                           'route' => 'backend_vrtour_skin_index',
                       ],
                       'hotspot' => [
                           'title' => 'Sản phẩm đầu tư(Lô đất)',
                           'route' => 'backend_vrtour_hotspot_index',
                       ],
                       'content' => [
                           'title' => 'Nội dung toàn cảnh',
                           'route' => 'backend_vrtour_content_index',
                       ]
                   ]
               ],
            ]
        ],
        'systems' => [
            'title' => 'Systems',
            'items' => [
                'file_manager' => [
                    'icon' => 'fas fa-file-archive',
                    'route' => 'backend_file_manager',
                    'title' => 'Files',
                ],
                'user' => [
                    'icon' => 'fas fa-users',
                    'title' => 'Quản lý user',
                    'items' => [
                        'user' => [
                            'title' => 'User',
                            'route' => 'backend_user'
                        ],
                        'group' => [
                            'title' => 'Group',
                            'route' => 'backend_group'
                        ]
                    ]
                ],
                'setting' => [
                    'icon' => 'fas fa-cogs',
                    'title' => 'Cài đặt hệ thống',
                    'items' => [
                        'general' => [
                            'title' => 'Cài đặt chung',
                            'route' => 'backend_setting_general'
                        ],
                        'seo' => [
                            'title' => 'SEO',
                            'route' => 'backend_setting_seo'
                        ],
                        'social' => [
                            'title' => 'Mạng xã hội',
                            'route' => 'backend_setting_social'
                        ],
                        'progress_template' => [
                            'title' => 'Bộ mốc tiến độ mặc định',
                            'route' => 'backend_setting_progress_template'
                        ]
                    ]
                ],
                'chatbot_management' => [
                    'icon' => 'fas fa-robot',
                    'title' => 'Cấu hình Chatbot',
                    'items' => [
                        'overview' => [
                            'title' => 'Tổng quan',
                            'route' => 'backend_chatbot_overview'
                        ],
                        'basic' => [
                            'title' => 'Cài đặt cơ bản',
                            'route' => 'backend_chatbot_basic'
                        ],
                        'sync' => [
                            'title' => 'Đồng bộ trí thức',
                            'route' => 'backend_chatbot_sync'
                        ],
                        'knowledge' => [
                            'title' => 'Tài liệu nội bộ',
                            'route' => 'backend_chatbot_knowledge'
                        ],
                        'usage' => [
                            'title' => 'Token & chi phí',
                            'route' => 'backend_chatbot_usage'
                        ],
                        'webhooks' => [
                            'title' => 'Webhook nhận vào',
                            'route' => 'backend_chatbot_webhooks'
                        ],
                        'prompts' => [
                            'title' => 'Kịch bản (Prompts)',
                            'route' => 'backend_chatbot_prompts'
                        ],
                        'blacklist' => [
                            'title' => 'Rào chắn (Blacklist)',
                            'route' => 'backend_chatbot_blacklist'
                        ],
                        'sessions' => [
                            'title' => 'Lịch sử & Insight',
                            'route' => 'backend_chatbot_sessions'
                        ],
                        'page_scenarios' => [
                            'title' => 'Kịch bản theo trang',
                            'route' => 'backend_chatbot_page_scenarios'
                        ],
                        'quality' => [
                            'title' => 'Chất lượng trả lời',
                            'route' => 'backend_chatbot_quality'
                        ],
                        'weekly_reports' => [
                            'title' => 'Báo cáo tuần LĐ',
                            'route' => 'backend_chatbot_weekly_reports'
                        ],
                        'citations' => [
                            'title' => 'Nguồn trích dẫn',
                            'route' => 'backend_chatbot_citations'
                        ],
                        'model_cycle' => [
                            'title' => 'Chu kỳ cải tiến & Model',
                            'route' => 'backend_chatbot_model_cycle'
                        ],
                        'procedures' => [
                            'title' => 'Kho thủ tục HC',
                            'route' => 'backend_chatbot_procedures'
                        ],
                        'config_history' => [
                            'title' => 'Lịch sử & Bản nháp',
                            'route' => 'backend_chatbot_config_history'
                        ],
                        'alert_emails' => [
                            'title' => 'Email cảnh báo AI',
                            'route' => 'backend_chatbot_alert_emails'
                        ]
                    ]
                ],
            ]
        ]
    ]
];