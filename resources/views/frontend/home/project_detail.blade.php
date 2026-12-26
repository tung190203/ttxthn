@extends('frontend.index')

@section('content')
<style>
    .pj-banner .breadcrumb {
        background: rgba(255, 255, 255, 0.6);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 8px;
        padding: 8px 16px;
        display: inline-flex;
        margin-bottom: 0;
    }

    /* ===== FULLPAGE SCROLL-SNAP: áp dụng trên html element =====
       Chỉ hoạt động khi body có class pj-detail-page (JS thêm vào) */
    body.pj-detail-page {
        overflow: hidden; /* tắt scroll của body */
    }

    body.pj-detail-page .page {
        height: 100vh;
        overflow-y: auto;
        scroll-snap-type: y mandatory;
        scroll-behavior: smooth;
        overflow-x: hidden;
    }

    /* Mỗi section = 1 trang (Ngoại trừ phần banner đầu tiên có layout riêng) */
    body.pj-detail-page .page__content section:not(.pj-banner) {
        min-height: 100vh;
        scroll-snap-align: start;
        scroll-snap-stop: always;
        /* Padding để trừ khoảng trống cho Header và Nav (thanh menu bên dưới) */
        padding-top: 100px;
        padding-bottom: 120px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    
    body.pj-detail-page .page__content section.pj-banner {
        scroll-snap-align: start;
        scroll-snap-stop: always;
        min-height: 100vh; /* Giữ snap nhưng không ép layout flex */
    }

    /* Footer sẽ được bọc lại bằng JS để snap chuẩn 100vh mà không vỡ layout */

    /* ===== NAV STICKY TOP (dưới hero banner, dính ngay dưới header xanh khi cuộn) ===== */
    body.pj-detail-page .project-nav {
        position: sticky !important;
        top: var(--pj-header-h, 64px) !important;
        bottom: auto !important;
        left: 0;
        right: 0;
        z-index: 998;
        background: #fff;
        box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08);
        padding: 10px 0;
    }

    body.pj-detail-page .project-nav .container {
        max-width: 1360px;
    }

    body.pj-detail-page .project-nav__list {
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: none;
        gap: 6px;
        width: fit-content;
        max-width: 100%;
        margin: 0 auto;
        padding: 2px 4px;
        justify-content: flex-start;
    }
    body.pj-detail-page .project-nav__list::-webkit-scrollbar {
        display: none;
    }
    body.pj-detail-page .project-nav__list li {
        flex-shrink: 0;
    }
    body.pj-detail-page .project-nav__list a {
        background: #D0ECFF;
        color: #1E3A8A;
        border-radius: 6px;
        font-weight: 600;
        font-size: 13px;
        padding: 8px 13px;
        line-height: 1.25;
        white-space: nowrap;
        transition: background-color 0.2s ease, color 0.2s ease;
    }
    body.pj-detail-page .project-nav__list a.active,
    body.pj-detail-page .project-nav__list a:hover {
        background: #2967FF !important;
        color: #ffffff !important;
    }

    @media (max-width: 991px) {
        body.pj-detail-page .project-nav {
            padding: 8px 0;
        }
        body.pj-detail-page .project-nav__list {
            justify-content: flex-start;
        }
    }

    /* ===== CỤM TIÊU ĐỀ "THÔNG TIN CHUNG | TIẾN ĐỘ DỰ ÁN" ===== */
    .pj-dual-heading {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px 32px;
        margin-bottom: 24px;
        flex-shrink: 0;
    }
    .pj-dual-heading__btn {
        background: none;
        border: none;
        padding: 0 0 8px 0;
        margin: 0;
        font-family: 'Montserrat', sans-serif;
        font-weight: 700;
        font-size: 28px;
        line-height: 1.25;
        color: #A3AFBF;
        cursor: pointer;
        position: relative;
        transition: color 0.2s ease;
    }
    .pj-dual-heading__btn:hover {
        color: #475569;
    }
    .pj-dual-heading__btn.is-active {
        color: #1F2937;
    }
    .pj-dual-heading__btn.is-active::after {
        content: '';
        position: absolute;
        left: 0;
        right: 0;
        bottom: 0;
        height: 4px;
        border-radius: 2px;
        background: #2967FF;
    }
    @media (max-width: 575.98px) {
        .pj-dual-heading {
            gap: 10px 20px;
            margin-bottom: 16px;
        }
        .pj-dual-heading__btn {
            font-size: 22px;
        }
    }

    /* ===== KHỐI TIẾN ĐỘ DỰ ÁN ===== */
    .pj-progress-panel {
        font-family: 'Montserrat', sans-serif;
        font-size: 13.5px;
        color: #1E293B;
    }
    .pj-progress-topbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px 16px;
        padding-bottom: 14px;
        margin-bottom: 18px;
        border-bottom: 1px solid #E2E8F0;
    }
    .pj-progress-topbar__left {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
    .pj-progress-label {
        font-weight: 700;
        color: #0F172A;
        font-size: 13.5px;
    }
    .pj-doing-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 11px;
        border-radius: 999px;
        background: #FFFBEB;
        border: 1px solid #F59E0B;
        color: #B45309;
        font-size: 12.5px;
        font-weight: 600;
    }
    .pj-doing-pill__dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #F59E0B;
        flex-shrink: 0;
    }
    .pj-progress-updated {
        font-size: 12px;
        color: #64748B;
        white-space: nowrap;
    }
    .pj-progress-note-block {
        margin-bottom: 20px;
    }
    .pj-progress-note-text {
        margin-top: 6px;
        line-height: 1.65;
        color: #1E293B;
        white-space: pre-line;
    }
    .pj-milestones-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 8px 4px 10px;
        margin-top: 8px;
    }
    .pj-milestones-row {
        display: grid;
        grid-auto-flow: column;
        grid-auto-columns: minmax(0, 1fr);
        align-items: start;
        width: 100%;
    }
    .pj-milestone-col {
        min-width: 0;
        width: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        cursor: pointer;
        background: none;
        border: none;
        padding: 0 4px;
        text-align: center;
    }
    .pj-milestone-col::before,
    .pj-milestone-col::after {
        content: '';
        position: absolute;
        top: 17px;
        height: 3px;
        z-index: 0;
    }
    .pj-milestone-col::before {
        left: 0;
        right: 50%;
        background: var(--line-left, #CBD5E1);
    }
    .pj-milestone-col::after {
        left: 50%;
        right: 0;
        background: var(--line-right, #CBD5E1);
    }
    .pj-milestone-col:first-child::before,
    .pj-milestone-col:last-child::after {
        display: none;
    }
    .pj-milestone-circle {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        font-weight: 700;
        position: relative;
        z-index: 1;
        transition: transform 0.18s ease, box-shadow 0.18s ease;
        flex-shrink: 0;
    }
    .pj-milestone-col:hover .pj-milestone-circle {
        transform: scale(1.06);
    }
    .pj-milestone-circle--done {
        background: #16A34A;
        color: #FFFFFF;
        border: 2px solid #16A34A;
    }
    .pj-milestone-circle--doing {
        background: #F59E0B;
        color: #FFFFFF;
        border: 2px solid #F59E0B;
    }
    .pj-milestone-circle--todo {
        background: #FFFFFF;
        color: #64748B;
        border: 2px solid #94A3B8;
    }
    .pj-milestone-col.is-selected .pj-milestone-circle {
        box-shadow: 0 0 0 5px rgba(41, 103, 255, 0.24);
    }
    .pj-milestone-name {
        margin-top: 8px;
        font-size: 12px;
        line-height: 1.35;
        min-height: calc(1.35em * 3);
        width: 100%;
        color: #334155;
        font-weight: 500;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        text-overflow: ellipsis;
        word-break: break-word;
    }
    .pj-milestone-col.is-selected .pj-milestone-name {
        color: #2967FF;
        font-weight: 700;
    }
    .pj-progress-legend {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin: 10px 0 16px;
        font-size: 12px;
        color: #475569;
    }
    .pj-progress-legend__item {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .pj-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        display: inline-block;
        flex-shrink: 0;
    }
    .pj-dot--done { background: #16A34A; }
    .pj-dot--doing { background: #F59E0B; }
    .pj-dot--todo { background: #FFFFFF; border: 2px solid #94A3B8; }
    .pj-milestone-detail {
        background: #F8FAFC;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 16px 20px;
    }
    .pj-milestone-detail__header {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 12px;
    }
    .pj-milestone-detail__title {
        font-weight: 700;
        font-size: 14px;
        color: #0F172A;
    }
    .pj-status-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 10px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
    }
    .pj-status-badge--done { background: #16A34A; color: #FFFFFF; }
    .pj-status-badge--doing { background: #F59E0B; color: #FFFFFF; }
    .pj-status-badge--todo { background: #E2E8F0; color: #475569; }
    .pj-working-box {
        background: #FFFBEB;
        border: 1px solid #FDE68A;
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 12px;
        font-size: 13.5px;
        line-height: 1.55;
        color: #1E293B;
    }
    .pj-working-box__label {
        font-weight: 700;
        color: #B45309;
    }
    .pj-items-list {
        list-style: none;
        padding: 0;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .pj-items-list li {
        display: flex;
        align-items: flex-start;
        gap: 9px;
        font-size: 13.5px;
        line-height: 1.5;
    }
    .pj-items-list li .pj-dot {
        margin-top: 5px;
    }
    .pj-item-content {
        font-weight: 600;
        color: #1E293B;
    }
    .pj-item-meta {
        color: #64748B;
        font-weight: 400;
        font-size: 12.5px;
        margin-left: 4px;
    }
    .pj-progress-empty {
        font-size: 13px;
        color: #64748B;
        font-style: italic;
        margin: 0;
    }
    .pj-progress-hint {
        margin-top: 12px;
        font-size: 12px;
        color: #94A3B8;
    }

    /* ===== RESPONSIVE MOBILE CHO THÔNG TIN CHUNG & TIẾN ĐỘ DỰ ÁN ===== */
    #pj-panel-general .custom-scrollbar,
    #pj-panel-progress .custom-scrollbar {
        scrollbar-gutter: stable;
    }
    #pj-panel-general .custom-scrollbar {
        overflow-x: auto;
        word-break: break-word;
        overflow-wrap: anywhere;
    }
    #pj-panel-general .custom-scrollbar img,
    #pj-panel-general .custom-scrollbar iframe,
    #pj-panel-general .custom-scrollbar video {
        max-width: 100% !important;
        height: auto !important;
    }
    #pj-panel-general .custom-scrollbar table {
        max-width: 100% !important;
        width: 100% !important;
        border-collapse: collapse;
    }

    @media (max-width: 767.98px) {
        body.pj-detail-page .page {
            scroll-snap-type: y proximity;
        }
        body.pj-detail-page #thong-tin-chung {
            height: auto !important;
            min-height: 100dvh;
            padding-top: calc(var(--pj-header-h, 56px) + 56px) !important;
            padding-bottom: 28px !important;
        }
        body.pj-detail-page #thong-tin-chung > .container {
            padding-left: 12px;
            padding-right: 12px;
        }
        body.pj-detail-page #thong-tin-chung .pj-dual-heading {
            gap: 8px 18px;
            margin-bottom: 14px;
            flex-wrap: nowrap;
            overflow-x: auto;
            justify-content: center;
            -webkit-overflow-scrolling: touch;
        }
        body.pj-detail-page #thong-tin-chung .pj-dual-heading__btn {
            font-size: 17px;
            padding-bottom: 6px;
            white-space: nowrap;
        }
        body.pj-detail-page #thong-tin-chung .section__title {
            font-size: 20px;
            margin-bottom: 14px;
        }
        #pj-panel-general,
        #pj-panel-progress {
            padding: 16px 14px !important;
            border-radius: 10px !important;
            flex: none !important;
            max-width: 100% !important;
        }
        #pj-panel-general .custom-scrollbar,
        #pj-panel-progress .custom-scrollbar {
            padding-right: 0 !important;
            overflow-y: visible !important;
            max-height: none !important;
            font-size: 14px;
            line-height: 1.6;
        }
        #pj-panel-general .custom-scrollbar table {
            display: block;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            font-size: 13px;
        }
        .pj-invest-status-bar {
            gap: 6px 8px;
            padding-bottom: 12px;
            margin-bottom: 12px;
        }
        .pj-invest-status-bar__label {
            font-size: 13px;
        }
        .pj-invest-status-bar__pill {
            font-size: 12.5px;
            padding: 4px 10px;
            max-width: 100%;
            white-space: normal;
            line-height: 1.35;
        }
        .pj-progress-topbar {
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
            padding-bottom: 12px;
            margin-bottom: 14px;
        }
        .pj-progress-topbar__left {
            width: 100%;
            gap: 6px;
        }
        .pj-doing-pill {
            border-radius: 10px;
            max-width: 100%;
            white-space: normal;
            word-break: break-word;
            align-items: flex-start;
            padding: 5px 10px;
            font-size: 12px;
            line-height: 1.4;
        }
        .pj-doing-pill__dot {
            margin-top: 5px;
        }
        .pj-progress-note-block {
            margin-bottom: 14px;
        }
        .pj-progress-note-text {
            font-size: 13px;
            line-height: 1.55;
            word-break: break-word;
        }
        .pj-milestones-scroll {
            margin: 6px -6px 4px;
            padding: 8px 6px 10px;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .pj-milestones-row {
            display: flex;
            min-width: max-content;
            justify-content: flex-start;
            gap: 0;
        }
        .pj-milestone-col {
            flex: 0 0 92px;
            min-width: 92px;
            max-width: 92px;
            padding: 0 4px;
        }
        .pj-milestone-circle {
            width: 30px;
            height: 30px;
            font-size: 12px;
        }
        .pj-milestone-col::before,
        .pj-milestone-col::after {
            top: 15px;
        }
        .pj-milestone-name {
            font-size: 11px;
            margin-top: 6px;
        }
        .pj-progress-legend {
            gap: 12px;
            margin: 8px 0 12px;
            font-size: 11.5px;
        }
        .pj-milestone-detail {
            padding: 12px 14px;
        }
        .pj-milestone-detail__header {
            gap: 6px 8px;
            margin-bottom: 10px;
        }
        .pj-milestone-detail__title {
            font-size: 13.5px;
            line-height: 1.4;
            word-break: break-word;
        }
        .pj-items-list li {
            font-size: 13px;
            gap: 8px;
        }
        .pj-items-list li > div {
            min-width: 0;
            word-break: break-word;
        }
        .pj-item-meta {
            display: inline-block;
            font-size: 12px;
            margin-left: 2px;
        }
    }

    @media (max-width: 399.98px) {
        body.pj-detail-page #thong-tin-chung .pj-dual-heading__btn {
            font-size: 15px;
        }
    }

    /* Fix Lợi thế nổi bật: đảo chiều xen kẽ khi đã bọc vào slide */
    body.pj-detail-page .swiper-slide:nth-child(even) .advantage {
        flex-direction: row-reverse;
    }

    /* Tùy chỉnh Layout cho Lợi thế nổi bật */
    body.pj-detail-page #loi-the-noi-bat .advantage-slider__container {
        padding: 15px 0;
        margin: -15px 0;
    }
    body.pj-detail-page #loi-the-noi-bat .swiper-wrapper {
        align-items: stretch;
    }
    body.pj-detail-page #loi-the-noi-bat .swiper-slide {
        height: auto;
    }
    body.pj-detail-page #loi-the-noi-bat .advantage {
        height: 100%;
    }
    body.pj-detail-page #loi-the-noi-bat .advantage__body {
        display: flex;
        flex-direction: column;
        min-height: 0;
    }
    body.pj-detail-page #loi-the-noi-bat .custom-index {
        background: #E8F0FE !important;
        color: #1A73E8 !important;
        font-size: 32px !important;
        font-weight: 800 !important;
        width: 60px !important;
        height: 60px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        border-radius: 8px !important;
        margin-right: 20px !important;
        line-height: 1 !important;
        flex-shrink: 0 !important;
        position: relative !important;
    }
    body.pj-detail-page #loi-the-noi-bat .custom-index::after {
        content: "";
        position: absolute;
        bottom: -15px;
        left: 0;
        width: 100%;
        height: 2px;
        background-color: #E8F0FE;
    }
    body.pj-detail-page #loi-the-noi-bat .custom-title {
        font-size: 16px !important;
        font-weight: 700 !important;
        margin-bottom: 0 !important;
        text-transform: uppercase !important;
        color: #333 !important;
        line-height: 1.4 !important;
    }
    body.pj-detail-page #loi-the-noi-bat .advantage__desc {
        flex: 1;
        overflow-y: auto;
        padding-right: 15px;
        margin-top: 10px;
    }
    body.pj-detail-page #loi-the-noi-bat .section__title {
        text-transform: uppercase !important;
        text-align: center !important;
        margin: 0 auto !important;
    }
    body.pj-detail-page #loi-the-noi-bat .custom-nav-align,
    body.pj-detail-page #phap-ly .custom-nav-align {
        position: absolute !important;
        right: 0 !important;
        top: 50% !important;
        transform: translateY(-50%) !important;
        margin: 0 !important;
        z-index: 10;
        display: flex;
        gap: 8px;
    }
    body.pj-detail-page #phap-ly .custom-nav-btn {
        width: 36px !important;
        height: 36px !important;
        background: #f1f5f9 !important;
        border-radius: 6px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        cursor: pointer;
        color: #333 !important;
        margin: 0 !important;
        box-shadow: none !important;
        border: none !important;
        position: static !important;
        transform: none !important;
        transition: all 0.2s;
    }
    body.pj-detail-page #phap-ly .custom-nav-btn:hover {
        background: #e2e8f0 !important;
    }
    body.pj-detail-page #phap-ly .custom-legal-text p {
        margin-bottom: 0;
    }

    /* Thẻ Tin tức & Thủ tục đầu tư - chiều cao bằng nhau */
    body.pj-detail-page #tin-tuc .swiper-wrapper,
    body.pj-detail-page #thu-tuc-dau-tu .swiper-wrapper {
        align-items: stretch;
    }
    body.pj-detail-page #tin-tuc .swiper-slide,
    body.pj-detail-page #thu-tuc-dau-tu .swiper-slide {
        height: auto;
    }
    body.pj-detail-page #tin-tuc .news,
    body.pj-detail-page #thu-tuc-dau-tu .news {
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    body.pj-detail-page #tin-tuc .news__body,
    body.pj-detail-page #thu-tuc-dau-tu .news__body {
        flex: 1;
        display: flex;
        flex-direction: column;
    }
    body.pj-detail-page #tin-tuc .news__desc,
    body.pj-detail-page #thu-tuc-dau-tu .news__desc {
        flex: 1;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    /* Tùy chỉnh thanh cuộn cho các khu vực nội dung dài (như Thông tin chung) */
    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: rgba(0, 0, 0, 0.05);
        border-radius: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(0, 0, 0, 0.2);
        border-radius: 4px;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: rgba(0, 0, 0, 0.4);
    }

    /* Đảm bảo icon không bị phóng to quá mức trên iPad/Mobile */
    body.pj-detail-page #ke-hoach-trien-khai .step-card > img {
        max-width: 150px;
        height: auto;
    }

    /* =========================================================
       CHỈ ÁP DỤNG ÉP KHUNG 100VH CHO MÀN HÌNH DESKTOP VÀ IPAD (>= 768px)
       Trên Mobile (< 768px), giao diện sẽ mở rộng tự nhiên.
       ========================================================= */
    @media (min-width: 768px) {
        /* Thu bé ảnh Thiết kế & mặt bằng để vừa trong 100vh */
        body.pj-detail-page #thiet-ke-va-mat-bang {
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 100px;
            padding-bottom: 140px; /* Trừ hao khoảng trống cho nav và header */
        }
        body.pj-detail-page #thiet-ke-va-mat-bang > .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .section__title,
        body.pj-detail-page #thiet-ke-va-mat-bang .section__desc {
            flex-shrink: 0;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider {
            flex: 1;
            min-height: 0;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__container,
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__container > .swiper-wrapper,
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__slide,
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__frame {
            height: 100% !important;
            width: 100%;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__frame::before {
            display: none !important;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .design-slider__frame img {
            position: absolute !important;
            top: 0;
            left: 0;
            width: 100% !important;
            height: 100% !important;
            object-fit: cover !important;
        }
        body.pj-detail-page #thiet-ke-va-mat-bang .design-thumb-slider {
            flex-shrink: 0;
        }
        
        /* Fix chiều cao Kế hoạch triển khai để vừa 100vh bằng cách ép khoảng cách */
        body.pj-detail-page #ke-hoach-trien-khai {
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 100px;
            padding-bottom: 130px;
        }
        body.pj-detail-page #ke-hoach-trien-khai > .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            justify-content: center;
        }
        /* Thu gọn khoảng cách các phần tử con để tự động khít 100vh mà không thu nhỏ ảnh */
        body.pj-detail-page #ke-hoach-trien-khai .section__title {
            margin-bottom: 30px !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card {
            padding: 20px !important;
            height: 100%;
            display: flex;
            flex-direction: column;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card > img {
            margin-bottom: 15px !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card h5 {
            margin-bottom: 15px !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card ul {
            margin-bottom: 0 !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card ul li {
            margin-bottom: 8px;
        }
        body.pj-detail-page #ke-hoach-trien-khai .note {
            margin-top: 20px !important;
        }
    }

    /* Đưa Kế hoạch triển khai thành dạng vuốt ngang trên Mobile để nhét vừa 1 session 100vh */
    @media (max-width: 767.98px) {
        body.pj-detail-page #ke-hoach-trien-khai {
            height: 100vh;
            display: flex;
            flex-direction: column;
            padding-top: 80px;
            padding-bottom: 120px;
        }
        body.pj-detail-page #ke-hoach-trien-khai > .container {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 0;
            justify-content: center;
        }
        body.pj-detail-page #ke-hoach-trien-khai .row {
            flex-wrap: nowrap;
            overflow-x: auto;
            overflow-y: hidden;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 20px;
            justify-content: flex-start !important;
            scrollbar-width: none; /* Ẩn thanh cuộn trên Firefox */
            scroll-snap-type: x mandatory; /* Bắt dính từng slide */
            scroll-behavior: smooth;
        }
        body.pj-detail-page #ke-hoach-trien-khai .row::-webkit-scrollbar {
            display: none; /* Ẩn thanh cuộn trên Chrome/Safari */
        }
        /* Ẩn mũi tên trên màn hình nhỏ */
        body.pj-detail-page #ke-hoach-trien-khai .row > .col-md-1 {
            display: none !important;
        }
        /* Thẻ bước chiếm 100% chiều rộng như slide */
        body.pj-detail-page #ke-hoach-trien-khai .row > .col-md-3 {
            flex: 0 0 100%;
            max-width: 100%;
            scroll-snap-align: center;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card {
            padding: 15px !important;
            height: 100%;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card > img {
            max-width: 80px;
            margin-bottom: 10px !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card h5 {
            font-size: 14px;
            margin-bottom: 10px !important;
        }
        body.pj-detail-page #ke-hoach-trien-khai .step-card ul li {
            margin-bottom: 5px;
            font-size: 13px;
        }
    }
    .pj-invest-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        border-radius: 999px;
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.3;
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
        border: 1.5px solid currentColor;
        margin-top: 10px;
    }
    .pj-invest-status-bar {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding-bottom: 16px;
        margin-bottom: 18px;
        border-bottom: 1px solid #e2e8f0;
    }
    .pj-invest-status-bar__label {
        font-weight: 700;
        color: #334155;
        font-size: 14.5px;
    }
    .pj-invest-status-bar__pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 5px 14px;
        border-radius: 999px;
        font-size: 13.5px;
        font-weight: 600;
    }
</style>
@php
    $investStatusInt = (int) ($project->is_invest ?? 0);
    if ($investStatusInt === 1) {
        $investStatusLabel = __('app.projects_with_investors');
        $investStatusColor = '#d9534f';
        $investStatusBg = 'rgba(217, 83, 79, 0.12)';
        $investStatusIcon = 'fa-check-circle';
    } elseif ($investStatusInt === 2) {
        $investStatusLabel = __('app.projects_proposed');
        $investStatusColor = '#d97706';
        $investStatusBg = 'rgba(217, 119, 6, 0.12)';
        $investStatusIcon = 'fa-handshake';
    } else {
        $investStatusLabel = __('app.projects_calling_for_investment');
        $investStatusColor = '#16a34a';
        $investStatusBg = 'rgba(22, 163, 74, 0.12)';
        $investStatusIcon = 'fa-bullhorn';
    }
@endphp
<div class="page__content">
    <!-- main content-->
    @if ($project->layout_id == 1)
    <section class="pj-banner pt-100">
        <nav>
            <div class="container">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a class="link-unstyled" href="{{ asset('/') }}"><i
                                class="fal fa-home me-2"></i><span>{{ __('app.home') }}</span></a></li>
                    @if (!empty($backUrl) && $backUrl !== url()->current())
                    <li class="breadcrumb-item">
                        <a href="{{ $backUrl }}">{{$backLabel}}</a>
                    </li>
                    @endif
                    <li class="breadcrumb-item active">{{$project->name}}</li>
                </ol>
            </div>
        </nav>
        <img class="pj-banner__bg" src="{{ $project->banner_image ?? 'default-banner.jpg' }}" alt="">
        <div class="pj-banner__wrapper">
            <div class="container" style="text-align: center;">
                <div style="background: rgba(255, 255, 255, 0.349);border-radius:8px;padding:10px 20px;display: inline-block;">
                    <div class="pj-banner__subtitle">{{ __('app.projects') }}</div>
                    <div class="pj-banner__title d-flex align-items-center justify-content-center" style="gap: 10px;">
                        {{ $project->name }}
                        <button class="btn btn-sm btn-light btn-bookmark" data-id="{{ $project->id }}" style="border-radius: 50%; width: 36px; height: 36px; padding: 0;">
                            <i class="{{ $isBookmarked ? 'fas' : 'far' }} fa-bookmark text-warning" style="font-size: 1.2rem;"></i>
                        </button>
                    </div>
                    <div class="mt-2">
                        <span class="pj-invest-status-badge" style="color: {{ $investStatusColor }};">
                            <i class="fas {{ $investStatusIcon }}"></i>
                            <span>{{ $investStatusLabel }}</span>
                        </span>
                    </div>
                </div>
                <div class="pj-banner__separator"></div>
                <div class="pj-banner__desc" style="background: white;border-radius:8px;padding:10px 20px;opacity: 0.9; text-align: justify;">{{ $project->short_desc ?? '' }}</div>
            </div>
        </div>
    </section>
    @elseif($project->layout_id == 2)
    <section class="pj-banner pt-100">
        <nav>
            <div class="container">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a class="link-unstyled" href="{{ asset('/') }}"><i
                                class="fal fa-home me-2"></i><span>{{ __('app.home') }}</span></a></li>
                    <li class="breadcrumb-item active">{{ __('app.investment_project_list') }}</li>
                </ol>
            </div>
        </nav>
        <img class="pj-banner__bg" src="{{ $project->banner_image ?? 'default-banner.jpg' }}" alt="">
        <div class="pj-banner__wrapper custom-wrapper">
            <div class="container" style="text-align: right;">
                <div style="background: rgba(255, 255, 255, 0.349);border-radius:8px;padding:10px 20px;display: inline-block;text-align: right;">
                    <div class="pj-banner__subtitle text-end">{{ __('app.projects') }}</div>
                    <div class="pj-banner__title text-end d-flex align-items-center justify-content-end" style="gap: 10px;">
                        <button class="btn btn-sm btn-light btn-bookmark" data-id="{{ $project->id }}" style="border-radius: 50%; width: 36px; height: 36px; padding: 0;">
                            <i class="{{ $isBookmarked ? 'fas' : 'far' }} fa-bookmark text-warning" style="font-size: 1.2rem;"></i>
                        </button>
                        {{ $project->name }}
                    </div>
                    <div class="mt-2 text-end">
                        <span class="pj-invest-status-badge" style="color: {{ $investStatusColor }};">
                            <i class="fas {{ $investStatusIcon }}"></i>
                            <span>{{ $investStatusLabel }}</span>
                        </span>
                    </div>
                </div>
                <div class="custom_desc" style="text-align:start">{{ $project->short_desc ?? '' }}</div>
            </div>
        </div>
    </section>
    @elseif($project->layout_id == 3)
    <section class="pj-banner pt-100">
        <nav>
            <div class="container">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a class="link-unstyled" href="{{ asset('/') }}"><i
                                class="fal fa-home me-2"></i><span>{{ __('app.home') }}</span></a></li>
                    <li class="breadcrumb-item active">{{ __('app.investment_project_list') }}</li>
                </ol>
            </div>
        </nav>
        <img class="pj-banner__bg" src="{{ $project->banner_image ?? 'default-banner.jpg' }}" alt="">
        <div class="pj-banner__wrapper custom-wrapper">
            <div class="container">
                <div style="background: rgba(255, 255, 255, 0.349);border-radius:8px;padding:10px 20px;display: inline-block;text-align: left;">
                    <div class="pj-banner__subtitle text-start">{{ __('app.projects') }}</div>
                    <div class="pj-banner__title text-start d-flex align-items-center" style="gap: 10px;">
                        {{ $project->name }}
                        <button class="btn btn-sm btn-light btn-bookmark" data-id="{{ $project->id }}" style="border-radius: 50%; width: 36px; height: 36px; padding: 0;">
                            <i class="{{ $isBookmarked ? 'fas' : 'far' }} fa-bookmark text-warning" style="font-size: 1.2rem;"></i>
                        </button>
                    </div>
                    <div class="mt-2 text-start">
                        <span class="pj-invest-status-badge" style="color: {{ $investStatusColor }};">
                            <i class="fas {{ $investStatusIcon }}"></i>
                            <span>{{ $investStatusLabel }}</span>
                        </span>
                    </div>
                </div>
                <div class="d-flex justify-content-end">
                    <div class="custom_desc">{{ $project->short_desc ?? '' }}</div>
                </div>
            </div>
        </div>
    </section>
    @endif

    @php
    // Kiểm tra các section có content hay không (strip tags và trim để loại bỏ HTML rỗng)
    $hasGeneralInfo = !empty(trim(strip_tags($project->description ?? '')));
    $hasLocation = !empty($project->location_image);
    $hasAdvantages = count(array_filter(explode(';', $project->advantage_images ?? ''))) > 0;
    $effectiveVrtourLink = $project->hide_vrtour ? null : $project->link_vrtour;
    $effectiveSandTableLink = $project->hide_saban ? null : $project->link_sand_table;
    $hasVirtualMap = !empty($effectiveSandTableLink) || !empty($effectiveVrtourLink);
    $hasDesign = count(array_filter(explode(';', $project->design_images ?? ''))) > 0;
    $hasLegal = count(array_filter(explode(';', $project->legal_file ?? ''))) > 0;
    $hasInvestmentGuide = isset($preferential) && count($preferential) > 0;
    $hasNews = isset($posts) && count($posts) > 0;
    $hasProgress = !empty($projectProgress) && !empty($projectProgress['enabled']) && !empty($projectProgress['milestones']);
    $showGeneralSection = $hasGeneralInfo || $hasProgress;
    @endphp

    <nav class="project-nav" id="project-detail-nav">
        <div class="container">
            <ul class="project-nav__list">
                @if($hasGeneralInfo)
                <li><a class="active" href="#thong-tin-chung" data-tab-switch="general">{{ __('app.general_info') }}</a></li>
                @endif
                @if($hasProgress)
                <li><a class="{{ !$hasGeneralInfo ? 'active' : '' }}" href="#tien-do" data-tab-switch="progress">{{ __('app.project_progress') }}</a></li>
                @endif
                @if($hasLocation)
                <li><a href="#vi-tri">{{ __('app.location') }}</a></li>
                @endif
                @if($hasAdvantages)
                <li><a href="#loi-the-noi-bat">{{ __('app.key_advantages') }}</a></li>
                @endif
                @if($hasVirtualMap)
                <li><a href="#sa-ban-ao">{{ __('app.virtual_map') }}</a></li>
                @endif
                @if($hasDesign)
                <li><a href="#thiet-ke-va-mat-bang">{{ __('app.design_and_layout') }}</a></li>
                @endif
                @if($hasLegal)
                <li><a href="#phap-ly">{{ __('app.legal_documents') }}</a></li>
                @endif
                @if($hasInvestmentGuide)
                <li><a href="#thu-tuc-dau-tu">{{ __('app.investment_procedure') }}</a></li>
                @endif
                @if($hasNews)
                <li><a href="#tin-tuc">{{ __('app.news') }}</a></li>
                @endif
                <li id="pj-ask-ai-nav-item">
                    <button type="button" id="pj-ask-ai-btn" style="border:none;border-radius:6px;font-weight:600;font-size:13px;padding:8px 13px;line-height:1.25;white-space:nowrap;cursor:pointer;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;">
                        <i class="fas fa-robot me-1"></i> {{ app()->getLocale() === 'en' ? 'Ask AI about this project' : 'Hỏi AI về dự án này' }}
                    </button>
                </li>
            </ul>
        </div>
    </nav>

    @if($showGeneralSection)
    <section class="section" id="thong-tin-chung" style="height: 100vh; padding-top: calc(var(--pj-header-h, 64px) + 68px); padding-bottom: 32px; display: flex; flex-direction: column; position: relative;">
        <img class="section__bg" src="{{ asset('./images/achitect-bg.png') }}" alt="" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0;">
        <div class="container" style="flex: 1; display: flex; flex-direction: column; min-height: 0; position: relative; z-index: 1;">
            @if($hasGeneralInfo && $hasProgress)
                <div class="pj-dual-heading" role="tablist" aria-label="{{ __('app.general_info') }} / {{ __('app.project_progress') }}">
                    <button type="button" class="pj-dual-heading__btn is-active" id="pj-tab-btn-general" data-tab-switch="general" role="tab" aria-selected="true">
                        {{ __('app.general_info') }}
                    </button>
                    <button type="button" class="pj-dual-heading__btn" id="pj-tab-btn-progress" data-tab-switch="progress" role="tab" aria-selected="false">
                        {{ __('app.project_progress') }}
                    </button>
                </div>
            @elseif($hasGeneralInfo)
                <h2 class="section__title" style="flex-shrink: 0;">{{ __('app.general_info') }}</h2>
            @else
                <h2 class="section__title" style="flex-shrink: 0;">{{ __('app.project_progress') }}</h2>
            @endif

            @if($hasGeneralInfo)
            <div id="pj-panel-general" class="mx-auto" style="background: #fff; border-radius: 8px; padding: 30px; max-width: 1000px; flex: 1; min-height: 0; display: flex; flex-direction: column; width: 100%; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div class="pj-invest-status-bar">
                    <span class="pj-invest-status-bar__label">{{ __('app.status') }}:</span>
                    <span class="pj-invest-status-bar__pill" style="color: {{ $investStatusColor }}; background: {{ $investStatusBg }}; border: 1px solid {{ $investStatusColor }};">
                        <i class="fas {{ $investStatusIcon }}"></i>
                        <span>{{ $investStatusLabel }}</span>
                    </span>
                </div>
                <div class="custom-scrollbar" style="flex: 1; min-height: 0; overflow-y: auto; padding-right: 20px; width: 100%;">
                    {!! $project->description !!}
                </div>
            </div>
            @endif

            @if($hasProgress)
            @php
                $progressMilestones = $projectProgress['milestones'] ?? [];
                $doingMilestones = array_values(array_filter($progressMilestones, fn($m) => ($m['status'] ?? '') === 'doing'));
                $progressNote = trim((string) ($projectProgress['note'] ?? ''));
                $publishedDisplay = $projectProgress['published_date_display'] ?? null;

                // Quy tắc chọn mốc mặc định (mục 3.2): mốc doing đầu tiên -> mốc done cuối -> mốc 1
                $defaultMilestoneIdx = 0;
                $foundDoing = false;
                foreach ($progressMilestones as $idx => $ms) {
                    if (($ms['status'] ?? '') === 'doing') {
                        $defaultMilestoneIdx = $idx;
                        $foundDoing = true;
                        break;
                    }
                }
                if (!$foundDoing) {
                    for ($idx = count($progressMilestones) - 1; $idx >= 0; $idx--) {
                        if (($progressMilestones[$idx]['status'] ?? '') === 'done') {
                            $defaultMilestoneIdx = $idx;
                            break;
                        }
                    }
                }
            @endphp
            <div id="pj-panel-progress" class="mx-auto pj-progress-panel" style="background: #fff; border-radius: 8px; padding: 30px; max-width: 1000px; flex: 1; min-height: 0; display: {{ $hasGeneralInfo ? 'none' : 'flex' }}; flex-direction: column; width: 100%; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                <div class="custom-scrollbar" style="flex: 1; min-height: 0; overflow-y: auto; padding-right: 8px; width: 100%;">
                    {{-- Dòng "Đang triển khai:" + "Cập nhật: dd/mm/yyyy" --}}
                    <div class="pj-progress-topbar">
                        <div class="pj-progress-topbar__left">
                            <span class="pj-progress-label">{{ __('app.progress_in_progress_label') }}</span>
                            @if(count($doingMilestones) > 0)
                                @foreach($doingMilestones as $dm)
                                    <span class="pj-doing-pill">
                                        <span class="pj-doing-pill__dot"></span>
                                        <span>{{ $dm['name'] }}</span>
                                    </span>
                                @endforeach
                            @else
                                <span style="color: #64748B; font-weight: 600;">—</span>
                            @endif
                        </div>
                        @if($publishedDisplay)
                            <div class="pj-progress-updated">{{ __('app.progress_updated_at') }} {{ $publishedDisplay }}</div>
                        @endif
                    </div>

                    {{-- Thuyết minh tiến độ (ẩn cả nhãn nếu trống) --}}
                    @if($progressNote !== '')
                        <div class="pj-progress-note-block">
                            <div class="pj-progress-label">{{ __('app.progress_note_label') }}</div>
                            <div class="pj-progress-note-text">{{ $progressNote }}</div>
                        </div>
                    @endif

                    {{-- Hàng các mốc tiến độ --}}
                    <div class="pj-progress-label">{{ __('app.progress_milestones_label') }}</div>
                    <div class="pj-milestones-scroll">
                        <div class="pj-milestones-row" id="pj-milestones-row">
                            @foreach($progressMilestones as $idx => $ms)
                                @php
                                    $st = $ms['status'] ?? 'todo';
                                    $prevSt = $idx > 0 ? ($progressMilestones[$idx - 1]['status'] ?? 'todo') : null;
                                    $nextSt = $idx < count($progressMilestones) - 1 ? ($progressMilestones[$idx + 1]['status'] ?? 'todo') : null;
                                    $lineLeft  = ($prevSt === 'done' && $st === 'done') ? '#16A34A' : '#CBD5E1';
                                    $lineRight = ($st === 'done' && $nextSt === 'done') ? '#16A34A' : '#CBD5E1';
                                @endphp
                                @php
                                    $stLabel = match($st) {
                                        'done' => __('app.progress_status_done'),
                                        'doing' => __('app.progress_status_doing'),
                                        default => (app()->getLocale() === 'en' ? 'Not started' : 'Chưa triển khai'),
                                    };
                                    $stColor = match($st) {
                                        'done' => '#15803d',
                                        'doing' => '#1d4ed8',
                                        default => '#64748b',
                                    };
                                    $msTime = $ms['time'] ?? $ms['date'] ?? $ms['completed_at'] ?? null;
                                @endphp
                                <button type="button"
                                    class="pj-milestone-col {{ $idx === $defaultMilestoneIdx ? 'is-selected' : '' }}"
                                    data-milestone-index="{{ $idx }}"
                                    title="{{ $ms['name'] }} ({{ $stLabel }})"
                                    style="--line-left: {{ $lineLeft }}; --line-right: {{ $lineRight }};">
                                    <span class="pj-milestone-circle pj-milestone-circle--{{ $st }}">{{ $idx + 1 }}</span>
                                    <span class="pj-milestone-name">{{ $ms['name'] }}</span>
                                    <span style="display:block;font-size:11px;font-weight:600;margin-top:4px;color:{{ $stColor }};">{{ $stLabel }}@if($msTime) · {{ $msTime }}@endif</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Chú thích 3 màu (không số đếm, không %) --}}
                    <div class="pj-progress-legend">
                        <span class="pj-progress-legend__item"><span class="pj-dot pj-dot--done"></span>{{ __('app.progress_status_done') }}</span>
                        <span class="pj-progress-legend__item"><span class="pj-dot pj-dot--doing"></span>{{ __('app.progress_status_doing') }}</span>
                    </div>

                    {{-- Ô chi tiết mốc đang chọn --}}
                    <div class="pj-milestone-detail" id="pj-milestone-detail"></div>

                    <div class="pj-progress-hint">{{ __('app.progress_click_hint') }}</div>
                </div>
            </div>
            @endif
        </div>
    </section>
    @endif

    @if($hasLocation)
    <section class="section position-relative" id="vi-tri" style="height: 100vh; padding: 0; margin: 0; overflow: hidden;">
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0;">
            <img src="{{ $project->location_image ?? asset('./images/position.jpg') }}" alt="" style="width: 100%; height: 100%; object-fit: cover; display: block;">
        </div>
        <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 10; pointer-events: none; padding-top: 100px;">
            <div class="container text-center">
                <h2 class="section__title" style="display: inline-block; background: #FFFFFFCC; padding: 10px 40px; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); margin: 0; pointer-events: auto; white-space: nowrap;">{{ __('app.location') }}</h2>
            </div>
        </div>
    </section>
    @endif

    @if($hasAdvantages)
    <section class="section section--light-blue" id="loi-the-noi-bat">
        <div class="container" style="position: relative;">
            <div class="position-relative mb-4 d-flex align-items-center justify-content-center" style="min-height: 40px;">
                <h2 class="section__title mb-0" style="margin: 0;">{{ __('app.key_advantages') }}</h2>
                <div class="news-slider__nav custom-nav-align" style="z-index: 10;">
                    <div class="advantage-slider__prev news-slider__prev"><i class="fal fa-sm fa-angle-left"></i></div>
                    <div class="advantage-slider__next news-slider__next"><i class="fal fa-sm fa-angle-right"></i></div>
                </div>
            </div>
            
            <div class="advantage-slider">
                <div class="advantage-slider__container swiper-container" style="overflow: hidden;">
                    <div class="swiper-wrapper">
                        @php
                        $images = $project->advantage_images ? array_filter(explode(';', $project->advantage_images)) : [];
                        $titlesRaw = is_array($project->advantage_titles)
                        ? $project->advantage_titles
                        : json_decode($project->advantage_titles, true);
                        $titles = $titlesRaw['vi'] ?? (is_array($titlesRaw) ? $titlesRaw : []);
                        $descsRaw = is_array($project->advantage_descriptions)
                        ? $project->advantage_descriptions
                        : json_decode($project->advantage_descriptions, true);
                        $descs = $descsRaw['vi'] ?? (is_array($descsRaw) ? $descsRaw : []);
                        $count = count($images);
                        @endphp

                        @for ($i = 0; $i < $count; $i++)
                        <div class="swiper-slide">
                            <div class="advantage">
                                <a class="advantage__frame" href="#!">
                                    <img src="{{ $images[$i] ?? '' }}" alt="" />
                                </a>
                                <div class="advantage__body">
                                    <div class="d-flex align-items-center pb-4 mb-3">
                                        <div class="advantage__index custom-index">{{ str_pad($i + 1, 2, '0', STR_PAD_LEFT) }}</div>
                                        <div class="advantage__title custom-title">{{ $titles[$i] ?? '' }}</div>
                                    </div>
                                    <div class="advantage__desc text-justify custom-scrollbar">
                                        {!! $descs[$i] ?? '' !!}
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endfor
                    </div>
                </div>
            </div>
        </div>
</section>
@endif

@if($hasVirtualMap)
<section class="section position-relative" id="sa-ban-ao" style="height: 100vh; padding: 0; margin: 0; overflow: hidden;">
    <!-- Khung Iframe 360 tràn viền 100vh -->
    @if($effectiveSandTableLink)
    <div id="vr-iframe-wrapper" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 0; pointer-events: none;">
        <iframe src="{{ $effectiveSandTableLink }}" frameborder="0" allowfullscreen allow="fullscreen" style="width: 100%; height: 100%; display: block;"></iframe>
    </div>
    
    <!-- Lớp khiên bảo vệ Scroll (Click để bật tương tác) -->
    <div id="vr-scroll-protector" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 5; cursor: pointer; display: flex; align-items: flex-end; justify-content: center; padding-bottom: 120px;" onclick="enableVrInteraction()">
        <div style="background: rgba(0,0,0,0.7); color: white; padding: 10px 24px; border-radius: 30px; font-size: 15px; border: 1px solid rgba(255,255,255,0.3); pointer-events: none; box-shadow: 0 4px 10px rgba(0,0,0,0.5);">
            <i class="fal fa-hand-pointer me-2"></i> Bấm vào màn hình để xoay Sa bàn
        </div>
    </div>
    
    <!-- Nút "Tắt tương tác" (Ẩn mặc định, hiện ra khi đã bật tương tác) -->
    <div id="vr-close-interaction" style="position: absolute; top: 110px; right: 20px; z-index: 20; display: none; cursor: pointer;" onclick="disableVrInteraction()">
        <div style="background: rgba(220, 53, 69, 0.9); color: white; padding: 10px 20px; border-radius: 8px; font-weight: bold; box-shadow: 0 4px 10px rgba(0,0,0,0.3);">
            <i class="fal fa-lock me-2"></i> Khóa Sa bàn để Cuộn trang
        </div>
    </div>
    @endif

    <!-- Lớp phủ chứa Tiêu đề và Nút bấm nằm đè lên trên Iframe -->
    <div class="section--overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; z-index: 10; pointer-events: none; padding-top: 100px;">
        <div class="container text-center">
            <h2 class="section__title text-white" style="pointer-events: auto; text-shadow: 0 2px 10px rgba(0,0,0,0.8);">{{ __('app.virtual_map') }}</h2>
            
            @if($effectiveVrtourLink)
            <div class="mt-4 d-flex justify-content-center align-items-center flex-wrap gap-3" style="pointer-events: auto; position: relative; z-index: 20;">
                <a href="{{ route('show_Vrtour', ['slug' => $project->slug]) }}" class="btn btn-warning text-white custom-btn-vrtour"
                    target="_blank" rel="noopener noreferrer">
                    {{ __('app.view_vr_tour') }}
                </a>
                <button type="button" class="btn btn-light fw-bold shadow" data-bs-toggle="modal" data-bs-target="#vrtourShareEmbedModal"
                    style="border-radius: 12px; padding: 16px 24px; font-size: 1.05rem; color: #0f172a; box-shadow: 0 4px 12px rgba(0,0,0,0.3); white-space: nowrap;">
                    <i class="fas fa-qrcode me-2"></i>QR &amp; Nhúng iframe
                </button>
            </div>
            @endif
        </div>
    </div>
</section>

@if($effectiveVrtourLink)
@php
    $vrPublicHotspots = \App\Models\Hotspot::where('vrtour_id', $project->id)
        ->where('is_draft', false)
        ->orderBy('id')
        ->get(['id', 'potision', 'tooltip']);
    $vrBaseDirectUrl = route('show_Vrtour', ['slug' => $project->slug]);
    $vrBaseEmbedUrl = route('show_Vrtour_embed', ['slug' => $project->slug]);
@endphp
<div class="modal fade" id="vrtourShareEmbedModal" tabindex="-1" aria-labelledby="vrtourShareEmbedLabel" aria-hidden="true" style="z-index: 100060;">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold" id="vrtourShareEmbedLabel">
                    <i class="fas fa-qrcode me-2"></i>Truy cập VRTour qua Mã QR &amp; Nhúng iframe
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-4">
                    <div class="col-md-5 text-center border-end">
                        <div class="fw-semibold mb-2">Quét mã QR mở trực tiếp VRTour</div>
                        <div id="feVrtourQrBox" class="d-inline-flex justify-content-center align-items-center p-3 bg-white border rounded shadow-sm mb-2" style="min-width: 196px; min-height: 196px;"></div>
                        <div class="mb-2 text-start">
                            <label class="form-label small fw-semibold mb-1" for="feVrHotspotSelect">Điểm đến (Hotspot deep-link)</label>
                            <select id="feVrHotspotSelect" class="form-select form-select-sm">
                                <option value="">Toàn cảnh VRTour dự án</option>
                                @foreach($vrPublicHotspots as $hs)
                                    <option value="{{ $hs->id }}">{{ $hs->tooltip ?: ($hs->potision ?: ('Hotspot #' . $hs->id)) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex justify-content-center gap-2 mt-2">
                            <button type="button" id="feVrDownloadQrBtn" class="btn btn-outline-primary btn-sm">
                                <i class="fas fa-download me-1"></i>Tải QR (PNG)
                            </button>
                            <a id="feVrOpenDirectBtn" href="{{ $vrBaseDirectUrl }}" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm">
                                Mở link ↗
                            </a>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <div class="fw-semibold mb-2">Mã nhúng <code>&lt;iframe&gt;</code> cho Website Sở/Ngành &amp; Đối tác</div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small mb-1" for="feVrWidth">Chiều rộng</label>
                                <input type="text" id="feVrWidth" class="form-control form-control-sm" value="100%">
                            </div>
                            <div class="col-6">
                                <label class="form-label small mb-1" for="feVrHeight">Chiều cao</label>
                                <input type="text" id="feVrHeight" class="form-control form-control-sm" value="600px">
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" id="feVrAutoplay" checked>
                                    <label class="form-check-label small" for="feVrAutoplay">Tự động phát (autoplay)</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check form-switch mt-1">
                                    <input class="form-check-input" type="checkbox" id="feVrControls" checked>
                                    <label class="form-check-label small" for="feVrControls">Hiện thanh điều hướng</label>
                                </div>
                            </div>
                        </div>
                        <label class="form-label small fw-semibold mb-1" for="feVrEmbedCode">Đoạn mã nhúng HTML</label>
                        <textarea id="feVrEmbedCode" class="form-control form-control-sm font-monospace" rows="4" readonly></textarea>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <a id="feVrPreviewEmbedBtn" href="{{ $vrBaseEmbedUrl }}" target="_blank" rel="noopener" class="btn btn-outline-info btn-sm">
                                <i class="fas fa-external-link-alt me-1"></i>Xem thử giao diện nhúng
                            </a>
                            <button type="button" id="feVrCopyEmbedBtn" class="btn btn-primary btn-sm">
                                <i class="fas fa-copy me-1"></i>Sao chép mã nhúng
                            </button>
                        </div>
                        <div id="feVrCopyStatus" class="small text-success mt-1"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function () {
        const directBase = @json($vrBaseDirectUrl);
        const embedBase = @json($vrBaseEmbedUrl);
        const qrBox = document.getElementById('feVrtourQrBox');
        const hsSel = document.getElementById('feVrHotspotSelect');
        const wInp = document.getElementById('feVrWidth');
        const hInp = document.getElementById('feVrHeight');
        const autoChk = document.getElementById('feVrAutoplay');
        const ctrlChk = document.getElementById('feVrControls');
        const codeArea = document.getElementById('feVrEmbedCode');
        const openDirectBtn = document.getElementById('feVrOpenDirectBtn');
        const previewBtn = document.getElementById('feVrPreviewEmbedBtn');
        const copyBtn = document.getElementById('feVrCopyEmbedBtn');
        const copyStatus = document.getElementById('feVrCopyStatus');
        const dlBtn = document.getElementById('feVrDownloadQrBtn');

        function renderShareControls() {
            if (!qrBox || !codeArea) return;
            const hsId = hsSel ? hsSel.value : '';
            const qs = new URLSearchParams({
                autoplay: autoChk && autoChk.checked ? '1' : '0',
                controls: ctrlChk && ctrlChk.checked ? '1' : '0'
            }).toString();

            const directUrl = hsId ? (directBase + '/hotspot/' + encodeURIComponent(hsId)) : directBase;
            const embedUrl = (hsId ? (embedBase + '/hotspot/' + encodeURIComponent(hsId)) : embedBase) + '?' + qs;
            const w = (wInp && wInp.value.trim()) || '100%';
            const h = (hInp && hInp.value.trim()) || '600px';

            if (openDirectBtn) openDirectBtn.href = directUrl;
            if (previewBtn) previewBtn.href = embedUrl;
            codeArea.value = `<iframe src="${embedUrl}" width="${w}" height="${h}" style="border:0;border-radius:8px;" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; xr-spatial-tracking"></iframe>`;

            qrBox.innerHTML = '';
            if (typeof QRCode !== 'undefined') {
                new QRCode(qrBox, {
                    text: directUrl,
                    width: 170,
                    height: 170,
                    correctLevel: QRCode.CorrectLevel.M
                });
            }
        }

        [hsSel, wInp, hInp, autoChk, ctrlChk].forEach(el => {
            if (el) el.addEventListener('change', renderShareControls);
            if (el && el.tagName === 'INPUT' && el.type === 'text') {
                el.addEventListener('input', renderShareControls);
            }
        });

        const modalEl = document.getElementById('vrtourShareEmbedModal');
        if (modalEl) {
            modalEl.addEventListener('shown.bs.modal', renderShareControls);
        }

        if (copyBtn && codeArea) {
            copyBtn.addEventListener('click', function () {
                navigator.clipboard.writeText(codeArea.value).then(() => {
                    if (copyStatus) {
                        copyStatus.textContent = 'Đã sao chép mã nhúng iframe!';
                        setTimeout(() => { copyStatus.textContent = ''; }, 2500);
                    }
                });
            });
        }

        if (dlBtn && qrBox) {
            dlBtn.addEventListener('click', function () {
                const canvas = qrBox.querySelector('canvas');
                const img = qrBox.querySelector('img');
                const dataUrl = canvas ? canvas.toDataURL('image/png') : (img ? img.src : '');
                if (!dataUrl) return;
                const a = document.createElement('a');
                a.href = dataUrl;
                a.download = 'vrtour-qr-{{ $project->slug }}.png';
                a.click();
            });
        }
    })();
</script>
@endif

<script>
    function enableVrInteraction() {
        document.getElementById('vr-iframe-wrapper').style.pointerEvents = 'auto';
        document.getElementById('vr-scroll-protector').style.display = 'none';
        document.getElementById('vr-close-interaction').style.display = 'block';
    }
    
    function disableVrInteraction() {
        document.getElementById('vr-iframe-wrapper').style.pointerEvents = 'none';
        document.getElementById('vr-scroll-protector').style.display = 'flex';
        document.getElementById('vr-close-interaction').style.display = 'none';
    }
</script>
@endif

@if($hasDesign)
<section class="section" id="thiet-ke-va-mat-bang">
    <div class="container">
        <h2 class="section__title">{{ __('app.design_and_layout') }}</h2>
        @if(!empty($project->design_short_desc))
        <div class="section__desc">{{ $project->design_short_desc }}</div>
        @endif
        <div class="design-slider">
            <div class="design-slider__container swiper-container">
                <div class="swiper-wrapper">
                    @php
                    $design_images = $project->design_images ? array_filter(explode(';', $project->design_images)) : [];
                    $design_descs_raw = is_array($project->design_description)
                    ? $project->design_description
                    : json_decode($project->design_description, true);
                    $design_descs = $design_descs_raw ?? [];
                    if (!is_array($design_descs)) {
                    $design_descs = [$design_descs];
                    }
                    $design_count = count($design_images);
                    @endphp

                    @if($design_count > 0)
                    @foreach ($design_images as $index => $image)
                    <div class="design-slider__slide swiper-slide">
                        <div class="design-slider__frame" style="cursor: zoom-in;" onclick="openDesignLightbox('{{ $image }}')">
                            <img src="{{ $image }}" alt="Design image {{ $index + 1 }}" />
                        </div>
                        @if(!empty($design_descs[$index]))
                        <div class="design-slider__overlay">
                            <div class="design-slider__content">
                                {{ $design_descs[$index] }}
                            </div>
                        </div>
                        @endif
                    </div>
                    @endforeach
                    @else
                    <p>Không có hình ảnh thiết kế.</p>
                    @endif
                </div>
            </div>
        </div>
        <div class="design-thumb-slider mt-3 mt-lg-10">
            <div class="design-thumb-slider__prev"><i class="fal fa-lg fa-angle-left"></i></div>
            <div class="design-thumb-slider__next"><i class="fal fa-lg fa-angle-right"></i></div>
            <div class="design-thumb-slider__container swiper-container">
                <div class="swiper-wrapper">
                    @for ($i = 0; $i < $design_count; $i++)
                        <div class="swiper-slide">
                        <div class="design-thumb-slider__frame"><img src="{{ $design_images[$i] }}" alt="" /></div>
                </div>
                @endfor
            </div>
        </div>
    </div>
    </div>
</section>
@endif

@if($hasLegal)
<section class="section section--light-blue" id="phap-ly">
    <div class="container" style="position: relative;">
        <div class="position-relative mb-2 d-flex align-items-center justify-content-center" style="min-height: 40px;">
            <h2 class="section__title mb-0" style="margin: 0; text-align: center;">{{ __('app.legal_documents') }}</h2>
            <div class="custom-nav-align">
                <div class="legal-slider__prev custom-nav-btn"><i class="fal fa-lg fa-angle-left"></i></div>
                <div class="legal-slider__next custom-nav-btn"><i class="fal fa-lg fa-angle-right"></i></div>
            </div>
        </div>
        
        @if(!empty($project->legal_short_desc))
        <div class="section__desc text-center mb-4" style="margin-top: 10px;">{{ $project->legal_short_desc }}</div>
        @endif
        
        <div class="legal-slider mt-4">
            <div class="legal-slider__container swiper-container" style="overflow: hidden; padding-bottom: 20px; margin-bottom: -20px;">
                <div class="swiper-wrapper" style="align-items: stretch;">
                    @php
                    $legal_files = $project->legal_file ? explode(';', $project->legal_file) : [];
                    $legal_descs_data = is_array($project->legal_description)
                    ? $project->legal_description
                    : json_decode($project->legal_description, true);
                    $legal_descs = $legal_descs_data ?? [];
                    @endphp
                    
                    @if(count($legal_files) > 0)
                    @foreach ($legal_files as $index => $file)
                    @php
                        $access = $project->checkLegalFileAccess($index);
                    @endphp
                    <div class="swiper-slide" style="height: auto;">
                        <div class="legal-card" style="height: 100%; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px rgba(0,0,0,0.07); overflow: hidden; display: flex; flex-direction: column; padding: 24px; position: relative;">
                            {{-- Access Level Badge --}}
                            <div style="margin-bottom: 12px;">
                                @if($access['level'] === 'public')
                                    <span class="badge" style="background: #E6F4EA; color: #137333; font-weight: 600; padding: 4px 10px; border-radius: 20px; font-size: 11px;">
                                        <i class="fas fa-globe-americas me-1"></i>{{ __('app.access_public') }}
                                    </span>
                                @elseif($access['level'] === 'login_required')
                                    <span class="badge" style="background: #FEF7E0; color: #B06000; font-weight: 600; padding: 4px 10px; border-radius: 20px; font-size: 11px;">
                                        <i class="fas fa-user-lock me-1"></i>{{ __('app.access_login_required') }}
                                    </span>
                                @else
                                    <span class="badge" style="background: #FCE8E6; color: #C5221F; font-weight: 600; padding: 4px 10px; border-radius: 20px; font-size: 11px;">
                                        <i class="fas fa-shield-alt me-1"></i>{{ __('app.access_internal') }}
                                    </span>
                                @endif
                            </div>

                            {{-- Icon + Title --}}
                            <div style="display: flex; align-items: flex-start; gap: 14px; flex: 1;">
                                <div style="flex-shrink: 0;">
                                    <div style="width: 52px; height: 52px; background: #EEF2FF; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <img src="{{ asset('./images/icon-pdf.svg') }}" alt="PDF" style="width: 28px; height: 28px; object-fit: contain;" />
                                    </div>
                                </div>
                                <div style="font-weight: 700; font-size: 14px; color: #111; line-height: 1.55; display: -webkit-box; -webkit-line-clamp: 5; -webkit-box-orient: vertical; overflow: hidden;">
                                    {{ $legal_descs[$index] ?? '' }}
                                </div>
                            </div>
                            {{-- Link / Action --}}
                            <div style="margin-top: 20px; margin-left: -24px; margin-right: -24px; margin-bottom: -24px; padding: 14px 24px; background: #EEF3FF; text-align: center;">
                                @if($access['can_access'])
                                    <a href="{{ asset($file) }}" target="_blank" rel="noopener noreferrer" style="color: #1A73E8; font-weight: 600; font-size: 14px; text-decoration: none;">
                                        {{ __('app.view_detail') }} &nbsp;<i class="far fa-arrow-right"></i>
                                    </a>
                                @elseif($access['reason'] === 'login')
                                    <a href="#" onclick="promptLoginForDoc(); return false;" style="color: #B06000; font-weight: 600; font-size: 14px; text-decoration: none;">
                                        <i class="far fa-lock me-1"></i>{{ __('app.sign_in_to_view') }}
                                    </a>
                                @else
                                    <a href="#" onclick="Swal.fire('{{ __('app.access_denied') }}', '{{ __('app.internal_doc_warning') }}', 'warning'); return false;" style="color: #999; font-weight: 600; font-size: 14px; text-decoration: none; cursor: not-allowed;">
                                        <i class="far fa-lock me-1"></i>{{ __('app.access_internal') }}
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endif

@if($hasInvestmentGuide)
<section class="section" id="thu-tuc-dau-tu">
    <div class="container">
        <h2 class="section__title pb-2">{{ __('app.incentives_process_procedures') }}</h2>
        <div class="news-slider">
            <div class="news-slider__nav">
                <div class="news-slider__prev"><i class="fal fa-fw fa-lg fa-angle-left"></i></div>
                <div class="news-slider__next"><i class="fal fa-fw fa-lg fa-angle-right"></i></div>
            </div>
            <div class="news-slider__container swiper-container">
                <div class="swiper-wrapper">
                    @foreach ($preferential as $item)
                    <div class="swiper-slide">
                        <div class="news"><a class="news__frame"
                                href="{{ route('investment_guide_detail', ['id' => $item->id, 'slug' => $item->slug, 'ref' => 'du-an-' . $project->id]) }}"><img
                                    src="{{ $item->image }}" alt="" /></a>
                            <div class="news__body">
                                <div class="news__info">
                                    <div class="news__time"><i
                                            class="fal fa-clock me-2"></i><span>{{ \Carbon\Carbon::parse($item->published_at)->format('d/m/Y') }}</span>
                                    </div>
                                    <a class="news__like" href="javascript:void(0)"
                                        data-id="{{ $item->id }}" data-type="App\Models\InvestmentGuide">
                                        <i class="fas fa-fw fa-heart {{ $item->is_interested ? 'text-danger' : '' }}"></i>
                                    </a>
                                </div>
                                <h3 class="news__title custom-desc"><a
                                        href="{{ route('investment_guide_detail', ['id' => $item->id, 'slug' => $item->slug, 'ref' => 'du-an-' . $project->id]) }}"
                                        data-tippy-content="{{$item->name}}">{{ $item->name }}</a>
                                </h3>
                                <div class="news__desc">{{ $item->description }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        <nav class="d-flex justify-content-center mt-40 mt-lg-60"><a class="button" href="{{ \App\Models\Category::getUrlByType(\App\Models\Category::CATEGORY_TYPE_INVESTMENT_HANDBOOK) }}" style="text-transform: capitalize;">{{ __('app.view_more') }}</a>
                </nav>
    </div>
</section>
@endif

@if($hasNews)
<section class="section" id="tin-tuc">
    <div class="container">
        <h2 class="section__title">{{ __('app.news') }}</h2>
        <div class="news-slider">
            <div class="news-slider__nav">
                <div class="news-slider__prev"><i class="fal fa-fw fa-lg fa-angle-left"></i></div>
                <div class="news-slider__next"><i class="fal fa-fw fa-lg fa-angle-right"></i></div>
            </div>
            <div class="news-slider__container swiper-container">
                <div class="swiper-wrapper">
                    @foreach ($posts as $item)
                    <div class="swiper-slide">
                        <div class="news"><a class="news__frame"
                                href="{{ route('post_detail', ['id' => $item->id, 'slug' => $item->slug, 'ref' => 'du-an-' . $project->id]) }}"><img
                                    src="{{ $item->image }}" alt="" /></a>
                            <div class="news__body">
                                <div class="news__info">
                                    <div class="news__time"><i
                                            class="fal fa-clock me-2"></i><span>{{ \Carbon\Carbon::parse($item->published_at)->format('d/m/Y') }}</span>
                                    </div>
                                    <a class="news__like" href="javascript:void(0)"
                                        data-id="{{ $item->id }}" data-type="App\Models\Post">
                                        <i class="fas fa-fw fa-heart {{ $item->is_interested ? 'text-danger' : '' }}"></i>
                                    </a>
                                </div>
                                <h3 class="news__title custom-desc"><a
                                        href="{{ route('post_detail', ['id' => $item->id, 'slug' => $item->slug, 'ref' => 'du-an-' . $project->id]) }}"
                                        data-tippy-content="{{$item->name}}">{{ $item->name }}</a>
                                </h3>
                                <div class="news__desc">{{ $item->description }}</div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        <nav class="d-flex justify-content-center mt-40 mt-lg-60"><a class="button" href="{{ \App\Models\Category::getUrlByType(\App\Models\Category::CATEGORY_TYPE_POST) }}" style="text-transform: capitalize;">{{ __('app.view_more') }}</a>
                </nav>
    </div>
</section>
@endif
</div>

{{-- Lightbox cho Thiết kế & Mặt bằng --}}
<div id="design-lightbox" onclick="closeDesignLightbox()" style="
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(0,0,0,0.92);
    align-items: center;
    justify-content: center;
    cursor: zoom-out;
">
    <button onclick="closeDesignLightbox()" style="
        position: absolute;
        top: 16px;
        right: 20px;
        background: rgba(255,255,255,0.15);
        border: none;
        color: #fff;
        font-size: 28px;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        line-height: 1;
        z-index: 1;
    " aria-label="Đóng">&times;</button>
    <img id="design-lightbox-img" src="" alt="" onclick="event.stopPropagation()" style="
        max-width: 92vw;
        max-height: 90vh;
        object-fit: contain;
        border-radius: 6px;
        box-shadow: 0 8px 40px rgba(0,0,0,0.6);
    " />
</div>

@endsection

@push('bottom')
<script>
    // Thiết lập ngữ cảnh trang dự án cho Trợ lý AI GĐ2 (mục 3.5 & 3.6)
    window.TTXT_CHAT_CONTEXT = {
        page: 'project',
        projectId: {{ (int) $project->id }},
        projectName: @json($project->name),
        scene: null
    };
    // Kiểm tra dự án đã có trong dữ liệu AI chưa (404 -> ẩn nút "Hỏi AI")
    (function initProjectAskAiButton() {
        const btn = document.getElementById('pj-ask-ai-btn');
        const navItem = document.getElementById('pj-ask-ai-nav-item');
        if (btn) {
            btn.addEventListener('click', function () {
                if (typeof window.openAiChatForProject === 'function') {
                    window.openAiChatForProject({{ (int) $project->id }}, @json($project->name));
                }
            });
        }
        const locale = @json(app()->getLocale() === 'en' ? 'en' : 'vi');
        fetch(`/chat/projects/{{ (int) $project->id }}/ask-ai?language=${locale}`)
            .then(r => {
                if (r.status === 404 && navItem) {
                    navItem.style.display = 'none';
                }
            })
            .catch(() => {});
    })();
</script>
<script>
    $(document).ready(function() {
        $('body').addClass('pj-detail-page');

        // Bọc cụm cuối trang vào 1 thẻ section min-height 100vh (display: block) 
        // để đảm bảo snap lấp đầy màn hình mà KHÔNG phá vỡ layout gốc trên màn hình lớn.
        $('.newsletter-wrapper, .news-links__partners, footer.footer').wrapAll('<section class="section footer-snap-wrapper" style="min-height: 100vh; scroll-snap-align: start; scroll-snap-stop: always; background-color: #F4F7FC;"></section>');

        const $scrollEl = $('.page');
        const $navLinks = $('.project-nav__list a');
        const $nav      = $('#project-detail-nav');
        const hasProgressTab = @json($hasProgress ?? false);
        const hasGeneralTab  = @json($hasGeneralInfo ?? false);
        let activeInfoTab    = hasGeneralTab ? 'general' : 'progress';

        function scrollToSectionEl($target) {
            if ($target.length && $scrollEl.length) {
                const pageTop = $scrollEl[0].getBoundingClientRect().top;
                const secTop  = $target[0].getBoundingClientRect().top;
                const offset  = $scrollEl[0].scrollTop + (secTop - pageTop);
                $scrollEl[0].scrollTo({ top: offset, behavior: 'smooth' });
            }
        }

        function switchGeneralProgressTab(tabName, shouldScroll = false) {
            if (!hasProgressTab && tabName === 'progress') return;
            if (!hasGeneralTab && tabName === 'general') return;

            activeInfoTab = tabName;
            const $panelGeneral  = $('#pj-panel-general');
            const $panelProgress = $('#pj-panel-progress');
            const $btnGeneral    = $('#pj-tab-btn-general');
            const $btnProgress   = $('#pj-tab-btn-progress');

            if (tabName === 'progress') {
                $panelGeneral.css('display', 'none');
                $panelProgress.css('display', 'flex');
                $btnGeneral.removeClass('is-active').attr('aria-selected', 'false');
                $btnProgress.addClass('is-active').attr('aria-selected', 'true');
            } else {
                $panelProgress.css('display', 'none');
                $panelGeneral.css('display', 'flex');
                $btnProgress.removeClass('is-active').attr('aria-selected', 'false');
                $btnGeneral.addClass('is-active').attr('aria-selected', 'true');
            }

            // Đồng bộ nút menu mục
            $navLinks.removeClass('active');
            const activeHref = tabName === 'progress' ? '#tien-do' : '#thong-tin-chung';
            $navLinks.filter('[href="' + activeHref + '"]').addClass('active');
            window._pjActiveTab = tabName;
            if (typeof window._pjSyncLangSwitchLinks === 'function') {
                window._pjSyncLangSwitchLinks();
            }

            if (shouldScroll) {
                scrollToSectionEl($('#thong-tin-chung'));
            }
        }

        // Bấm cụm tiêu đề "Thông tin chung | Tiến độ dự án"
        $(document).on('click', '.pj-dual-heading__btn', function() {
            const tabName = $(this).data('tab-switch');
            switchGeneralProgressTab(tabName, false);
        });

        // Click menu mục: snap đến đúng section (riêng Thông tin chung & Tiến độ dự án dùng chung section #thong-tin-chung)
        $navLinks.on('click', function(e) {
            e.preventDefault();
            const tabSwitch = $(this).data('tab-switch');
            if (tabSwitch === 'general' || tabSwitch === 'progress') {
                switchGeneralProgressTab(tabSwitch, true);
                return;
            }
            const targetId = $(this).attr('href');
            scrollToSectionEl($(targetId));
        });

        // Khởi tạo tương tác mốc tiến độ
        @if($hasProgress)
        (function initProjectProgressUI() {
            const milestones = @json($projectProgress['milestones'] ?? []);
            const defaultIdx = {{ $defaultMilestoneIdx ?? 0 }};
            const detailBox  = document.getElementById('pj-milestone-detail');
            const rowEl      = document.getElementById('pj-milestones-row');

            const statusLabels = {
                done:  @json(__('app.progress_status_done')),
                doing: @json(__('app.progress_status_doing')),
                todo:  @json(__('app.progress_status_todo'))
            };
            const milestonePrefix = @json(__('app.progress_milestone_prefix'));
            const workingOnLabel  = @json(__('app.progress_working_on'));
            const noItemsText     = @json(__('app.progress_no_items'));

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#39;');
            }

            let currentMilestoneIdx = defaultIdx;

            function renderMilestoneDetail(idx) {
                const m = milestones[idx];
                if (!m || !detailBox) return;
                currentMilestoneIdx = idx;
                window._pjActiveMilestoneIdx = idx;
                if (typeof window._pjSyncLangSwitchLinks === 'function') {
                    window._pjSyncLangSwitchLinks();
                }

                const st = m.status || 'todo';
                const badgeText = statusLabels[st] || statusLabels.todo;
                let html = `
                    <div class="pj-milestone-detail__header">
                        <span class="pj-milestone-detail__title">${escapeHtml(milestonePrefix)} ${idx + 1}: ${escapeHtml(m.name)}</span>
                        <span class="pj-status-badge pj-status-badge--${st}">${escapeHtml(badgeText)}</span>
                    </div>
                `;

                const items = Array.isArray(m.items) ? m.items : [];
                if (items.length > 0) {
                    html += '<ul class="pj-items-list">';
                    items.forEach(function(item) {
                        const ist = item.status || 'todo';
                        const iLabel = statusLabels[ist] || statusLabels.todo;
                        const metaParts = [];
                        if (item.time_label) metaParts.push(item.time_label);
                        metaParts.push(iLabel);
                        html += `
                            <li>
                                <span class="pj-dot pj-dot--${ist}"></span>
                                <div>
                                    <span class="pj-item-content">${escapeHtml(item.content)}</span>
                                    <span class="pj-item-meta">(${escapeHtml(metaParts.join(' · '))})</span>
                                </div>
                            </li>
                        `;
                    });
                    html += '</ul>';
                } else {
                    html += `<p class="pj-progress-empty">${escapeHtml(noItemsText)}</p>`;
                }

                detailBox.innerHTML = html;

                if (rowEl) {
                    rowEl.querySelectorAll('.pj-milestone-col').forEach(function(btn) {
                        btn.classList.toggle('is-selected', Number(btn.dataset.milestoneIndex) === idx);
                    });
                }
            }

            if (rowEl) {
                rowEl.addEventListener('click', function(e) {
                    const btn = e.target.closest('.pj-milestone-col');
                    if (!btn) return;
                    renderMilestoneDetail(Number(btn.dataset.milestoneIndex));
                });
            }

            // Khôi phục trạng thái tab Tiến độ & mốc đang xem khi chuyển ngôn ngữ (sessionStorage hoặc hash #tien-do / #tien-do-m{idx})
            let initialIdx = defaultIdx;
            let shouldOpenProgress = false;

            try {
                const rawState = sessionStorage.getItem('pj_lang_switch_state');
                if (rawState) {
                    sessionStorage.removeItem('pj_lang_switch_state');
                    const saved = JSON.parse(rawState);
                    if (saved && Number(saved.projectId) === {{ (int) $project->id }} && saved.tab === 'progress') {
                        shouldOpenProgress = true;
                        if (typeof saved.milestoneIdx === 'number' && milestones[saved.milestoneIdx]) {
                            initialIdx = saved.milestoneIdx;
                        }
                    }
                }
            } catch (e) {}

            function parseProgressHash() {
                const h = window.location.hash || '';
                if (h === '#tien-do' || h === '#ke-hoach-trien-khai') {
                    return { matched: true, idx: null };
                }
                const m = h.match(/^#tien-do-m(\d+)$/);
                if (m) {
                    return { matched: true, idx: Number(m[1]) };
                }
                return { matched: false, idx: null };
            }

            const hashInfo = parseProgressHash();
            if (hashInfo.matched) {
                shouldOpenProgress = true;
                if (hashInfo.idx !== null && milestones[hashInfo.idx]) {
                    initialIdx = hashInfo.idx;
                }
            }

            renderMilestoneDetail(initialIdx);

            if (shouldOpenProgress) {
                switchGeneralProgressTab('progress', false);
                setTimeout(function() {
                    scrollToSectionEl($('#thong-tin-chung'));
                }, 80);
            }

            window.addEventListener('hashchange', function() {
                const info = parseProgressHash();
                if (info.matched) {
                    if (info.idx !== null && milestones[info.idx]) {
                        renderMilestoneDetail(info.idx);
                    }
                    switchGeneralProgressTab('progress', true);
                }
            });
        })();
        @endif

        // Cập nhật trực tiếp href của nút chuyển ngôn ngữ & bắt click ở capture phase (tránh bị .h-dropdown__menu stopPropagation chặn)
        window._pjSyncLangSwitchLinks = function() {
            const $panelProgress = $('#pj-panel-progress');
            const isProgressActive = window._pjActiveTab === 'progress'
                || ($panelProgress.length && $panelProgress.is(':visible'));
            const mIdx = typeof window._pjActiveMilestoneIdx === 'number' ? window._pjActiveMilestoneIdx : 0;

            document.querySelectorAll('.js-lang-switch').forEach(function(link) {
                const baseHref = (link.getAttribute('href') || '').split('#')[0];
                if (!baseHref) return;
                link.setAttribute('href', isProgressActive ? (baseHref + '#tien-do-m' + mIdx) : baseHref);
            });
        };
        window._pjSyncLangSwitchLinks();

        document.addEventListener('click', function(e) {
            const link = e.target && e.target.closest ? e.target.closest('.js-lang-switch') : null;
            if (!link) return;

            try {
                const $panelProgress = $('#pj-panel-progress');
                const isProgressActive = window._pjActiveTab === 'progress'
                    || ($panelProgress.length && $panelProgress.is(':visible'));

                if (isProgressActive) {
                    const mIdx = typeof window._pjActiveMilestoneIdx === 'number' ? window._pjActiveMilestoneIdx : 0;
                    sessionStorage.setItem('pj_lang_switch_state', JSON.stringify({
                        projectId: {{ (int) $project->id }},
                        tab: 'progress',
                        milestoneIdx: mIdx
                    }));
                    const baseHref = (link.getAttribute('href') || '').split('#')[0];
                    if (baseHref) {
                        link.setAttribute('href', baseHref + '#tien-do-m' + mIdx);
                    }
                }
            } catch (err) {}
        }, true);

        // ===== STICKY HEADER (Vì .page là thẻ cuộn nên phải viết riêng) =====
        const $header = $('.header');
        const $headerWrapper = $('.header__wrapper');

        function syncHeaderHeightVar() {
            const h = ($headerWrapper.length && $headerWrapper.outerHeight())
                ? $headerWrapper.outerHeight()
                : ($header.length ? $header.outerHeight() : 64);
            document.documentElement.style.setProperty('--pj-header-h', h + 'px');
        }
        syncHeaderHeightVar();
        window.addEventListener('resize', syncHeaderHeightVar);

        function updateStickyHeader() {
            if ($(window).width() < 1200) {
                syncHeaderHeightVar();
                return;
            }
            if ($scrollEl[0].scrollTop > 80) {
                if (!$header.hasClass('is-sticky')) {
                    $header.css('min-height', $headerWrapper.outerHeight() + 'px');
                    $header.addClass('is-sticky');
                }
            } else {
                if ($header.hasClass('is-sticky')) {
                    $header.removeClass('is-sticky');
                    $header.css('min-height', '');
                }
            }
            syncHeaderHeightVar();
        }

        // Scroll + scrollend
        if ($scrollEl.length) {
            let rafPending = false;
            function onScroll() {
                if (!rafPending) {
                    rafPending = true;
                    requestAnimationFrame(function() {
                        updateScrollSpy();
                        updateStickyHeader();
                        rafPending = false;
                    });
                }
            }
            $scrollEl[0].addEventListener('scroll',    onScroll, { passive: true });
            $scrollEl[0].addEventListener('scrollend', onScroll, { passive: true });
        }

        // Scroll spy
        function updateScrollSpy() {
            if (!$scrollEl.length) return;
            const scrollTop = $scrollEl[0].scrollTop;
            const viewH     = $scrollEl[0].clientHeight;
            const midPoint  = scrollTop + viewH / 2;

            let currentId = null;
            $scrollEl.find('.page__content section[id]').each(function() {
                let top = 0, el = this;
                while (el && el !== $scrollEl[0]) { top += el.offsetTop; el = el.offsetParent; }
                const bottom = top + this.offsetHeight;
                if (midPoint >= top && midPoint < bottom) {
                    currentId = '#' + this.id;
                    return false;
                }
            });

            if (currentId) {
                if (currentId === '#thong-tin-chung' && hasProgressTab && activeInfoTab === 'progress') {
                    currentId = '#tien-do';
                }
                $navLinks.removeClass('active');
                $navLinks.filter('[href="' + currentId + '"]').addClass('active');
            }
        }

        updateScrollSpy();

        // ===== Modal Bookmark Note =====
        var $bookmarkModal = $(
            '<div class="modal fade" id="bookmarkNoteModal" tabindex="-1" role="dialog">' +
                '<div class="modal-dialog" role="document">' +
                    '<div class="modal-content">' +
                        '<div class="modal-header">' +
                            '<h5 class="modal-title">Ghi chú & Phân loại Dự án</h5>' +
                            '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>' +
                        '</div>' +
                        '<div class="modal-body">' +
                            '<form id="bookmarkNoteForm">' +
                                '<input type="hidden" name="bookmark_id" id="modal_bookmark_id">' +
                                '<div class="form-group mb-3">' +
                                    '<label>Ghi chú cá nhân (tuỳ chọn)</label>' +
                                    '<textarea name="notes" id="modal_bookmark_notes" class="form-control" rows="3" placeholder="Ví dụ: Cần hỏi thêm về pháp lý..."></textarea>' +
                                '</div>' +
                                '<div class="form-group mb-3">' +
                                    '<label>Nhãn (tuỳ chọn)</label>' +
                                    '<input type="text" name="tag" id="modal_bookmark_tag" class="form-control" placeholder="Ví dụ: Quan trọng, Ưu tiên...">' +
                                '</div>' +
                            '</form>' +
                        '</div>' +
                        '<div class="modal-footer">' +
                            '<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Để sau</button>' +
                            '<button type="button" class="btn btn-primary" id="btnSaveBookmarkNote">Lưu Ghi chú</button>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</div>'
        );
        $('body').append($bookmarkModal);

        $('#btnSaveBookmarkNote').on('click', function() {
            var bookmarkId = $('#modal_bookmark_id').val();
            var notes = $('#modal_bookmark_notes').val();
            var tag = $('#modal_bookmark_tag').val();
            
            $.ajax({
                url: `{{ url('/interest') }}/${bookmarkId}`,
                method: 'PUT',
                data: {
                    _token: '{{ csrf_token() }}',
                    notes: notes,
                    tag: tag
                },
                dataType: 'json',
                success: function(res) {
                    if (res.success) {
                        toastr.success(res.message);
                        $('#bookmarkNoteModal').modal('hide');
                    } else {
                        toastr.error(res.message);
                    }
                }
            });
        });

        if ($('.advantage-slider__container').length) {
            new Swiper('.advantage-slider__container', {
                slidesPerView: 1,
                spaceBetween: 20,
                navigation: {
                    prevEl: '.advantage-slider__prev',
                    nextEl: '.advantage-slider__next',
                }
            });
        }

        // ===== KHỞI TẠO SWIPER CHO VĂN BẢN PHÁP QUY =====
        if ($('.legal-slider__container').length) {
            new Swiper('.legal-slider__container', {
                slidesPerView: 1,
                spaceBetween: 20,
                navigation: {
                    prevEl: '.legal-slider__prev',
                    nextEl: '.legal-slider__next',
                },
                breakpoints: {
                    768: {
                        slidesPerView: 2,
                    },
                    992: {
                        slidesPerView: 3,
                    }
                }
            });
        }
    });

    // ===== LIGHTBOX CHO THIẾT KẾ & MẶT BẰNG =====
    function openDesignLightbox(src) {
        var lb = document.getElementById('design-lightbox');
        document.getElementById('design-lightbox-img').src = src;
        lb.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
    function closeDesignLightbox() {
        document.getElementById('design-lightbox').style.display = 'none';
        document.getElementById('design-lightbox-img').src = '';
        document.body.style.overflow = '';
    }
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') closeDesignLightbox();
    });

    function promptLoginForDoc() {
        Swal.fire({
            title: '{{ __('app.access_login_required') }}',
            text: '{{ __('app.login_to_view_doc') }}',
            icon: 'info',
            showCancelButton: true,
            confirmButtonText: '{{ __('app.login') }}',
            cancelButtonText: '{{ __('app.cancel') }}'
        }).then((result) => {
            if (result.isConfirmed) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var myModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('md-sign-in'));
                    if (myModal) myModal.show();
                } else {
                    $('#md-sign-in').modal('show');
                }
            }
        });
    }

    $(document).on('click', '.btn-bookmark', function(e) {
        e.preventDefault();
        var $btn = $(this);
        var projectId = $btn.data('id');
        
        $.ajax({
            url: '{{ route('interest') }}',
            method: 'POST',
            data: { 
                _token: '{{ csrf_token() }}',
                interestable_id: projectId,
                interestable_type: 'App\\Models\\Project'
            },
            dataType: 'json',
            success: function(res) {
                if (res.success) {
                    var $icon = $btn.find('i');
                    if (res.bookmarked) {
                        $icon.removeClass('far').addClass('fas');
                        toastr.success(res.message);
                        // Mở modal nếu response trả về bookmark_id (cần update API trả về id)
                        if (res.bookmark_id) {
                            $('#modal_bookmark_id').val(res.bookmark_id);
                            $('#modal_bookmark_notes').val('');
                            $('#modal_bookmark_tag').val('');
                            $('#bookmarkNoteModal').modal('show');
                        }
                    } else {
                        $icon.removeClass('fas').addClass('far');
                        toastr.success(res.message);
                    }
                } else {
                    toastr.error(res.message);
                }
            },
            error: function(xhr) {
                if (xhr.status === 401) {
                    toastr.error('Bạn cần đăng nhập để sử dụng tính năng này.');
                } else {
                    toastr.error('Có lỗi xảy ra, vui lòng thử lại.');
                }
            }
        });
    });
</script>
@endpush