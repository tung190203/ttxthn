<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'vi' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>{{ $project->name }} - VR Tour 360° | Đầu tư Hà Nội</title>
  <link rel="stylesheet" type="text/css" href="{{ asset('vendor/fontawesome-pro/css/all.min.css') }}" />
  @php
    $vrCbPrimary = \App\Models\Setting::getSettingByKey('chatbot_primary_color', '#1a6fc4') ?: '#1a6fc4';
    $vrCbAvatar = \App\Models\Setting::getSettingByKey('chatbot_avatar');
    $vrCbName = \App\Models\Setting::getSettingByKey('chatbot_name', __('app.assistant_ai'));
  @endphp
  <style>
    :root {
      --cb-primary: {{ $vrCbPrimary }};
      --cb-primary-gradient: linear-gradient(135deg, {{ $vrCbPrimary }}, #00d2ff);
    }
    * { box-sizing: border-box; }
    html, body {
      margin: 0;
      padding: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      background: #0f172a;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: #f8fafc;
    }
    .vr-stage {
      position: relative;
      width: 100%;
      height: 100%;
      display: flex;
      flex-direction: column;
    }
    .vr-frame {
      flex: 1;
      width: 100%;
      height: 100%;
      border: 0;
      background: #000;
    }
    .vr-topbar {
      position: absolute;
      top: 12px;
      left: 12px;
      right: 12px;
      z-index: 20;
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 10px;
      pointer-events: none;
    }
    .vr-pill {
      pointer-events: auto;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      background: rgba(15, 23, 42, 0.78);
      backdrop-filter: blur(8px);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 999px;
      padding: 7px 14px;
      font-size: 13px;
      color: #fff;
      text-decoration: none;
      box-shadow: 0 4px 16px rgba(0, 0, 0, 0.25);
    }
    .vr-pill__title {
      font-weight: 600;
      max-width: 320px;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .vr-controls {
      pointer-events: auto;
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .vr-btn {
      border: 1px solid rgba(255, 255, 255, 0.18);
      background: rgba(15, 23, 42, 0.8);
      color: #fff;
      border-radius: 8px;
      padding: 6px 11px;
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      transition: background 0.15s ease;
    }
    .vr-btn:hover { background: rgba(37, 99, 235, 0.9); }
    .vr-select {
      border: 1px solid rgba(255, 255, 255, 0.2);
      background: rgba(15, 23, 42, 0.85);
      color: #fff;
      border-radius: 8px;
      padding: 6px 10px;
      font-size: 12px;
      max-width: 220px;
      cursor: pointer;
    }
    .hotspot-card {
      position: absolute;
      left: 14px;
      bottom: 14px;
      z-index: 25;
      width: min(360px, calc(100vw - 28px));
      background: rgba(15, 23, 42, 0.9);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(148, 163, 184, 0.28);
      border-radius: 12px;
      padding: 14px 16px;
      box-shadow: 0 10px 28px rgba(0, 0, 0, 0.35);
      font-size: 13px;
      line-height: 1.45;
    }
    .hotspot-card__head {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 8px;
    }
    .hotspot-card__title {
      font-size: 15px;
      font-weight: 700;
      color: #fff;
      margin: 0;
    }
    .hotspot-card__close {
      background: none;
      border: 0;
      color: #94a3b8;
      font-size: 18px;
      line-height: 1;
      cursor: pointer;
      padding: 0 2px;
    }
    .hotspot-card__close:hover { color: #fff; }
    .hotspot-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 600;
      padding: 2px 9px;
      border-radius: 999px;
      margin-bottom: 8px;
      background: #2563eb;
      color: #fff;
    }
    .hotspot-meta {
      display: grid;
      grid-template-columns: auto 1fr;
      gap: 4px 10px;
      font-size: 12.5px;
      color: #e2e8f0;
    }
    .hotspot-meta__label { color: #94a3b8; }
    @media (max-width: 640px) {
      .vr-pill__title { max-width: 150px; }
      .vr-select { max-width: 135px; }
    }
    /* VR Tour AI Assistant overlay - đồng bộ 100% icon, màu sắc & layout với Trợ lý AI trang chủ */
    .vr-ai-fab {
      position: absolute;
      right: 24px;
      bottom: 24px;
      z-index: 30;
      width: 60px;
      height: 60px;
      border-radius: 50%;
      background: var(--cb-primary-gradient);
      color: #fff;
      border: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 24px;
      cursor: pointer;
      box-shadow: 0 10px 25px rgba(26, 111, 196, 0.45);
      transition: transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275), box-shadow 0.25s ease;
    }
    .vr-ai-fab:hover {
      transform: scale(1.08);
      box-shadow: 0 14px 32px rgba(26, 111, 196, 0.55);
    }
    .vr-ai-drawer {
      position: absolute;
      right: 24px;
      bottom: 96px;
      z-index: 35;
      width: min(400px, calc(100vw - 32px));
      height: min(620px, calc(100vh - 120px));
      background: #f8fafc;
      color: #1e293b;
      border: 1px solid rgba(255, 255, 255, 0.45);
      border-radius: 20px;
      display: none;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22);
      transition: width 0.25s ease, height 0.25s ease, bottom 0.25s ease, right 0.25s ease;
    }
    .vr-ai-drawer.open { display: flex; }
    .vr-ai-drawer.expanded {
      width: min(820px, calc(100vw - 48px));
      height: calc(100vh - 110px);
    }
    .vr-ai-head {
      padding: 14px 18px;
      background: var(--cb-primary-gradient);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      flex-shrink: 0;
    }
    .vr-ai-head-info {
      display: flex;
      align-items: center;
      gap: 10px;
      min-width: 0;
      flex: 1;
    }
    .vr-ai-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: rgba(255, 255, 255, 0.22);
      border: 1px solid rgba(255, 255, 255, 0.35);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 19px;
      color: #fff;
      overflow: hidden;
      flex-shrink: 0;
    }
    .vr-ai-avatar img {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    .vr-ai-title-wrap {
      min-width: 0;
      display: flex;
      flex-direction: column;
    }
    .vr-ai-title-row {
      display: flex;
      align-items: center;
      gap: 6px;
    }
    .vr-ai-title {
      font-size: 15px;
      font-weight: 600;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .vr-ai-status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #22c55e;
      flex-shrink: 0;
    }
    .vr-ai-subtitle {
      font-size: 11px;
      color: rgba(255, 255, 255, 0.85);
    }
    .vr-ai-head-actions {
      display: flex;
      align-items: center;
      gap: 4px;
      flex-shrink: 0;
    }
    .vr-ai-head-actions button {
      background: transparent;
      border: 0;
      color: #fff;
      width: 30px;
      height: 30px;
      border-radius: 50%;
      font-size: 15px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: background 0.15s ease;
    }
    .vr-ai-head-actions button:hover { background: rgba(255, 255, 255, 0.22); }
    .vr-ai-scene-bar {
      padding: 8px 14px;
      background: #ffffff;
      border-bottom: 1px solid #e2e8f0;
      font-size: 12px;
      display: none;
      flex-direction: column;
      gap: 6px;
      overflow: hidden;
      flex-shrink: 0;
    }
    .vr-ai-scene-bar.visible { display: flex; }
    .vr-ai-scene-row {
      display: flex;
      align-items: center;
      gap: 6px;
      width: 100%;
      min-width: 0;
    }
    .vr-ai-scene-row label {
      color: var(--cb-primary) !important;
      font-weight: 600;
      font-size: 11.5px;
    }
    .vr-ai-scene-row select {
      flex: 1 1 auto;
      min-width: 0;
      width: 100%;
      max-width: 100%;
      padding: 5px 8px;
      background: #f8fafc;
      color: #1e293b;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      font-size: 12px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .vr-ai-narration-details summary {
      cursor: pointer;
      color: var(--cb-primary);
      font-weight: 600;
      font-size: 11.5px;
      user-select: none;
    }
    .vr-ai-narration {
      font-size: 12px;
      color: #475569;
      max-height: 76px;
      overflow-y: auto;
      line-height: 1.45;
      white-space: pre-line;
      margin-top: 4px;
    }
    .vr-ai-msgs {
      flex: 1;
      overflow-y: auto;
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
      font-size: 13.5px;
      background: #f8fafc;
    }
    .vr-ai-msg {
      max-width: 90%;
      padding: 11px 14px;
      border-radius: 16px;
      line-height: 1.5;
      word-break: break-word;
    }
    .vr-ai-msg.has-table { max-width: 100%; width: 100%; }
    .vr-ai-msg.user {
      align-self: flex-end;
      background: var(--cb-primary);
      color: #fff;
      border-bottom-right-radius: 4px;
      box-shadow: 0 2px 8px rgba(26, 111, 196, 0.22);
    }
    .vr-ai-msg.bot {
      align-self: flex-start;
      background: #ffffff;
      border: 1px solid #e2e8f0;
      color: #334155;
      border-bottom-left-radius: 4px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .vr-ai-msg.bot a { color: var(--cb-primary); text-decoration: underline; }
    .vr-ai-msg.bot h3, .vr-ai-msg.bot h4 { margin: 8px 0 4px; font-size: 14px; color: var(--cb-primary); }
    .vr-ai-msg.bot ul, .vr-ai-msg.bot ol { margin: 4px 0 6px; padding-left: 18px; }
    .vr-ai-msg.bot p { margin: 0 0 6px; }
    .vr-ai-msg.bot p:last-child { margin-bottom: 0; }
    .vr-ai-table-wrap { overflow-x: auto; margin: 8px 0; border-radius: 8px; border: 1px solid #cbd5e1; }
    .vr-ai-table { width: 100%; border-collapse: collapse; font-size: 12px; background: #fff; }
    .vr-ai-table th, .vr-ai-table td { padding: 7px 9px; border: 1px solid #e2e8f0; text-align: left; color: #334155; }
    .vr-ai-table th { background: #f1f5f9; color: #0f172a; font-weight: 700; white-space: nowrap; }
    .vr-ai-cards { display: flex; flex-direction: column; gap: 8px; margin-top: 8px; }
    .vr-ai-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 4px rgba(0,0,0,0.05); }
    .vr-ai-card img { width: 100%; height: 110px; object-fit: cover; display: block; }
    .vr-ai-card-body { padding: 10px 12px; }
    .vr-ai-card-title { font-weight: 700; font-size: 13px; margin-bottom: 4px; color: #0f172a; }
    .vr-ai-card-meta { display: flex; flex-wrap: wrap; gap: 6px; font-size: 11.5px; color: #64748b; margin-bottom: 7px; }
    .vr-ai-card-actions { display: flex; flex-wrap: wrap; gap: 6px; }
    .vr-ai-action-btn {
      display: inline-flex; align-items: center; gap: 5px; padding: 5px 10px;
      border-radius: 8px; font-size: 11.5px; font-weight: 600; text-decoration: none !important;
      background: #f1f5f9; color: var(--cb-primary) !important; border: 1px solid #cbd5e1; cursor: pointer;
    }
    .vr-ai-action-btn:hover { background: #e2e8f0; }
    .vr-ai-action-btn.primary { background: var(--cb-primary); color: #fff !important; border-color: var(--cb-primary); }
    .vr-ai-resources { display: flex; flex-direction: column; gap: 3px; margin-top: 6px; font-size: 11.5px; }
    .vr-ai-citations { margin-top: 8px; padding-top: 6px; border-top: 1px dashed #cbd5e1; font-size: 11.5px; color: #64748b; }
    .vr-ai-feedback { display: flex; align-items: center; gap: 8px; margin-top: 8px; padding-top: 5px; border-top: 1px solid #f1f5f9; }
    .vr-ai-fb-btn {
      background: transparent; border: 0; color: #94a3b8;
      border-radius: 6px; padding: 3px 6px; font-size: 13px; cursor: pointer;
      display: inline-flex; align-items: center; gap: 4px;
    }
    .vr-ai-fb-btn:hover, .vr-ai-fb-btn.active { color: var(--cb-primary); background: #eff6ff; }
    .vr-ai-msg.status {
      align-self: flex-start;
      font-size: 12px;
      color: #64748b;
      background: #fff;
      border: 1px dashed #cbd5e1;
      padding: 7px 12px;
      border-radius: 12px;
    }
    .vr-ai-suggestions {
      padding: 8px 14px;
      display: flex;
      flex-wrap: wrap;
      gap: 6px;
      background: #fff;
      border-top: 1px solid #e2e8f0;
      flex-shrink: 0;
    }
    .vr-ai-chip {
      background: #f8fafc;
      border: 1px solid #cbd5e1;
      color: var(--cb-primary);
      border-radius: 999px;
      padding: 5px 11px;
      font-size: 12px;
      font-weight: 500;
      cursor: pointer;
    }
    .vr-ai-chip:hover { background: var(--cb-primary); color: #fff; border-color: var(--cb-primary); }
    .vr-ai-footer {
      padding: 12px 14px 10px;
      background: #ffffff;
      border-top: 1px solid #e2e8f0;
      flex-shrink: 0;
    }
    .vr-ai-form {
      display: flex;
      align-items: center;
      gap: 6px;
      background: #f1f5f9;
      border: 1px solid #e2e8f0;
      border-radius: 999px;
      padding: 4px 5px 4px 14px;
    }
    .vr-ai-form:focus-within {
      background: #fff;
      border-color: var(--cb-primary);
    }
    .vr-ai-form input {
      flex: 1;
      background: transparent;
      border: 0;
      color: #1e293b;
      padding: 6px 0;
      font-size: 13.5px;
      outline: none;
    }
    .vr-ai-form button {
      width: 36px;
      height: 36px;
      background: var(--cb-primary);
      color: #fff;
      border: 0;
      border-radius: 50%;
      font-size: 14px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      flex-shrink: 0;
    }
    .vr-ai-form button:disabled { opacity: 0.55; cursor: not-allowed; }
    .vr-ai-disclaimer {
      font-size: 11px;
      color: #94a3b8;
      text-align: center;
      margin-top: 6px;
    }
    @media (max-width: 480px) {
      .vr-ai-fab { width: 52px; height: 52px; right: 16px; bottom: 16px; font-size: 20px; }
      .vr-ai-drawer {
        right: 0; left: 0; bottom: 0;
        width: 100vw; max-width: 100vw;
        height: 90dvh; max-height: 90dvh;
        border-radius: 20px 20px 0 0;
      }
      .vr-ai-drawer.expanded { height: 100dvh; max-height: 100dvh; border-radius: 0; }
    }
  </style>
</head>
<body>
  <div class="vr-stage" id="vrStage">
    @if(!empty($embedOptions['controls']))
      <div class="vr-topbar">
        <div class="vr-controls">
          @if(isset($hotspots) && $hotspots->count() > 0)
            <select id="vrHotspotSelect" class="vr-select" aria-label="Chọn điểm hotspot">
              <option value="">-- Điểm nổi bật ({{ $hotspots->count() }}) --</option>
              @foreach($hotspots as $hs)
                @php
                  $hsLabel = $hs->tooltip ?: ($hs->potision ?: ('Hotspot #' . $hs->id));
                @endphp
                <option value="{{ $hs->id }}" {{ ($activeHotspot && $activeHotspot->id === $hs->id) ? 'selected' : '' }}>
                  {{ $hsLabel }}
                </option>
              @endforeach
            </select>
          @endif
          <button type="button" class="vr-btn" id="vrFullscreenBtn" title="Toàn màn hình">⛶ Toàn màn hình</button>
          <a class="vr-btn" href="{{ route('project_detail', ['slug' => $project->slug]) }}" target="_blank" rel="noopener">Chi tiết ↗</a>
        </div>
      </div>
    @endif

    <iframe
      id="vrMainFrame"
      class="vr-frame"
      src="{{ $iframeUrl }}"
      allowfullscreen
      allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; xr-spatial-tracking">
    </iframe>

    @if($activeHotspot)
      @php
        $statusObj = $activeHotspot->investmentProductStatus;
        $statusName = $statusObj->name ?? null;
        $statusColor = $statusObj->color ?? '#2563eb';
        $hsTitle = $activeHotspot->tooltip ?: ($activeHotspot->potision ?: ('Hotspot #' . $activeHotspot->id));
      @endphp
      <div class="hotspot-card" id="hotspotCard">
        <div class="hotspot-card__head">
          <h3 class="hotspot-card__title">{{ $hsTitle }}</h3>
          <button type="button" class="hotspot-card__close" id="closeHotspotCard" aria-label="Đóng">&times;</button>
        </div>
        @if($statusName)
          <span class="hotspot-badge" style="background: {{ $statusColor }};">{{ $statusName }}</span>
        @endif
        <div class="hotspot-meta">
          @if($activeHotspot->potision)
            <span class="hotspot-meta__label">Mã điểm:</span>
            <span>{{ $activeHotspot->potision }}</span>
          @endif
          @if($activeHotspot->acreage)
            <span class="hotspot-meta__label">Diện tích:</span>
            <span>{{ $activeHotspot->acreage }} {{ $activeHotspot->unit ? 'km' : 'ha' }}</span>
          @endif
          @if($activeHotspot->intended_use)
            <span class="hotspot-meta__label">Mục đích:</span>
            <span>{{ $activeHotspot->intended_use }}</span>
          @endif
          @if($activeHotspot->available_amenities)
            <span class="hotspot-meta__label">Tiện ích:</span>
            <span>{{ $activeHotspot->available_amenities }}</span>
          @endif
          @if($activeHotspot->contact_info)
            <span class="hotspot-meta__label">Liên hệ:</span>
            <span>{{ $activeHotspot->contact_info }}</span>
          @endif
        </div>
      </div>
    @endif

    <!-- VR Tour AI Assistant (đồng bộ giao diện & icon từ Trợ lý AI trang chủ) -->
    <button type="button" class="vr-ai-fab" id="vrAiToggleBtn" title="{{ $vrCbName }}">
      <i class="fal fa-comment-alt-lines"></i>
    </button>
    <div class="vr-ai-drawer" id="vrAiDrawer">
      <div class="vr-ai-head">
        <div class="vr-ai-head-info">
          <div class="vr-ai-avatar">
            @if(!empty($vrCbAvatar))
              <img src="{{ asset($vrCbAvatar) }}" alt="{{ $vrCbName }}">
            @else
              <i class="fas fa-robot"></i>
            @endif
          </div>
          <div class="vr-ai-title-wrap">
            <div class="vr-ai-title-row">
              <span class="vr-ai-title">{{ $vrCbName }}</span>
              <span class="vr-ai-status-dot"></span>
            </div>
            <span class="vr-ai-subtitle">{{ app()->getLocale() === 'en' ? 'Online' : 'Trực tuyến' }}</span>
          </div>
        </div>
        <div class="vr-ai-head-actions">
          <button type="button" id="vrAiExpandBtn" title="{{ __('app.chatbot_expand_title') }}"><i class="fal fa-expand-alt"></i></button>
          <button type="button" id="vrAiCloseBtn" title="{{ __('app.chatbot_close_title') }}"><i class="fal fa-times"></i></button>
        </div>
      </div>
      <div class="vr-ai-scene-bar" id="vrAiSceneBar">
        <div class="vr-ai-scene-row">
          <label for="vrAiSceneSelect" style="white-space:nowrap;flex-shrink:0;">Phân cảnh:</label>
          <select id="vrAiSceneSelect" class="vr-select"></select>
        </div>
        <details class="vr-ai-narration-details">
          <summary><i class="fal fa-volume-up"></i> Thuyết minh phân cảnh</summary>
          <div class="vr-ai-narration" id="vrAiNarration"></div>
        </details>
        <audio id="vrAiAudio" controls style="width:100%;height:30px;display:none;"></audio>
      </div>
      <div class="vr-ai-msgs" id="vrAiMsgs"></div>
      <div class="vr-ai-suggestions" id="vrAiSuggestions" style="display:none;"></div>
      <div class="vr-ai-footer">
        <form class="vr-ai-form" id="vrAiForm">
          <input type="text" id="vrAiInput" placeholder="{{ __('app.chatbot_input_placeholder') }}" autocomplete="off">
          <button type="submit" id="vrAiSendBtn" title="Gửi"><i class="fas fa-paper-plane"></i></button>
        </form>
        <div class="vr-ai-disclaimer">{{ __('app.chatbot_ai_disclaimer') }}</div>
      </div>
    </div>
  </div>

  <script>
    (function () {
      const stage = document.getElementById('vrStage');
      const fsBtn = document.getElementById('vrFullscreenBtn');
      const closeCard = document.getElementById('closeHotspotCard');
      const hotspotCard = document.getElementById('hotspotCard');
      const hsSelect = document.getElementById('vrHotspotSelect');
      const basePath = @json(!empty($embedOptions['is_embed']) ? route('show_Vrtour_embed', ['slug' => $project->slug]) : route('show_Vrtour', ['slug' => $project->slug]));
      const queryParams = {
        autoplay: @json(!empty($embedOptions['autoplay']) ? '1' : '0'),
        controls: @json(!empty($embedOptions['controls']) ? '1' : '0'),
      };

      if (fsBtn && stage) {
        fsBtn.addEventListener('click', function () {
          if (!document.fullscreenElement) {
            (stage.requestFullscreen || stage.webkitRequestFullscreen || function(){}).call(stage);
          } else {
            (document.exitFullscreen || document.webkitExitFullscreen || function(){}).call(document);
          }
        });
      }

      if (closeCard && hotspotCard) {
        closeCard.addEventListener('click', function () {
          hotspotCard.style.display = 'none';
        });
      }

      function navigateToHotspot(hotspotId) {
        const qs = new URLSearchParams(queryParams);
        if (hotspotId) {
          window.location.href = basePath + '/hotspot/' + encodeURIComponent(hotspotId) + '?' + qs.toString();
        } else {
          window.location.href = basePath + '?' + qs.toString();
        }
      }

      if (hsSelect) {
        hsSelect.addEventListener('change', function () {
          navigateToHotspot(this.value);
        });
      }

      // Bridge postMessage cho portal đối tác khi nhúng iframe
      if (window.parent && window.parent !== window) {
        window.parent.postMessage({
          type: 'vrtour:ready',
          projectId: @json($project->id),
          projectSlug: @json($project->slug),
          hotspotId: @json($activeHotspot ? $activeHotspot->id : null),
        }, '*');
      }

      window.addEventListener('message', function (ev) {
        if (!ev.data || typeof ev.data !== 'object') return;
        if (ev.data.type === 'vrtour:selectHotspot' && ev.data.hotspotId) {
          navigateToHotspot(ev.data.hotspotId);
        }
        if (ev.data.type === 'vrtour:sceneChanged' && ev.data.scene !== undefined && ev.data.scene !== null) {
          vrAiSetScene(parseInt(ev.data.scene, 10));
        }
      });

      // === VR Tour AI Assistant (v2 section 3.6) ===
      const vrProjectId = @json((int) $project->id);
      const vrLocale = @json(app()->getLocale() === 'en' ? 'en' : 'vi');
      const vrCsrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
      const vrToggleBtn = document.getElementById('vrAiToggleBtn');
      const vrDrawer = document.getElementById('vrAiDrawer');
      const vrCloseBtn = document.getElementById('vrAiCloseBtn');
      const vrMsgs = document.getElementById('vrAiMsgs');
      const vrSuggestions = document.getElementById('vrAiSuggestions');
      const vrForm = document.getElementById('vrAiForm');
      const vrInput = document.getElementById('vrAiInput');
      const vrSendBtn = document.getElementById('vrAiSendBtn');
      const vrSceneBar = document.getElementById('vrAiSceneBar');
      const vrSceneSelect = document.getElementById('vrAiSceneSelect');
      const vrNarration = document.getElementById('vrAiNarration');
      const vrAudio = document.getElementById('vrAiAudio');

      let vrAiInited = false;
      let vrScenesData = [];
      let vrActiveScene = 0;

      function vrGetSessionId() {
        let uid = localStorage.getItem('ttxt_chat_user_id');
        if (!uid || !/^user-[a-z0-9]{6,12}$/.test(uid)) {
          const chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
          let r = '';
          for (let i = 0; i < 8; i++) r += chars.charAt(Math.floor(Math.random() * chars.length));
          uid = 'user-' + r;
          localStorage.setItem('ttxt_chat_user_id', uid);
        }
        return `${uid}-p${vrProjectId}`;
      }

      function vrEscape(s) {
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      }

      function vrRenderMarkdown(raw) {
        if (!raw) return '';
        const lines = String(raw).replace(/\r\n/g, '\n').split('\n');
        let html = '';
        let inUl = false;
        let inOl = false;
        let tableRows = [];

        const inlineFmt = (str) => {
          let t = vrEscape(str);
          t = t.replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/[^\s)]+)\)/g, '<a href="$2" target="_blank" rel="noopener noreferrer">$1</a>');
          t = t.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>');
          t = t.replace(/\*([^*]+)\*/g, '<em>$1</em>');
          t = t.replace(/`([^`]+)`/g, '<code>$1</code>');
          return t;
        };

        const flushLists = () => {
          if (inUl) { html += '</ul>'; inUl = false; }
          if (inOl) { html += '</ol>'; inOl = false; }
        };

        const flushTable = () => {
          if (!tableRows.length) return;
          const cleanRows = tableRows.filter(r => !/^\|?[\s:-]+(\|[\s:-]+)+\|?$/.test(r.trim()));
          if (cleanRows.length) {
            html += '<div class="vr-ai-table-wrap"><table class="vr-ai-table">';
            cleanRows.forEach((row, idx) => {
              const cells = row.trim().replace(/^\|/, '').replace(/\|$/, '').split('|');
              const tag = idx === 0 ? 'th' : 'td';
              html += '<tr>' + cells.map(c => `<${tag}>${inlineFmt(c.trim())}</${tag}>`).join('') + '</tr>';
            });
            html += '</table></div>';
          }
          tableRows = [];
        };

        lines.forEach(line => {
          const trimmed = line.trim();
          if (trimmed.startsWith('|') && trimmed.includes('|')) {
            flushLists();
            tableRows.push(trimmed);
            return;
          }
          flushTable();

          if (!trimmed) {
            flushLists();
            return;
          }
          if (/^###\s+/.test(trimmed)) {
            flushLists();
            html += `<h4>${inlineFmt(trimmed.replace(/^###\s+/, ''))}</h4>`;
          } else if (/^##\s+/.test(trimmed)) {
            flushLists();
            html += `<h3>${inlineFmt(trimmed.replace(/^##\s+/, ''))}</h3>`;
          } else if (/^[-*•]\s+/.test(trimmed)) {
            if (inOl) { html += '</ol>'; inOl = false; }
            if (!inUl) { html += '<ul>'; inUl = true; }
            html += `<li>${inlineFmt(trimmed.replace(/^[-*•]\s+/, ''))}</li>`;
          } else if (/^\d+\.\s+/.test(trimmed)) {
            if (inUl) { html += '</ul>'; inUl = false; }
            if (!inOl) { html += '<ol>'; inOl = true; }
            html += `<li>${inlineFmt(trimmed.replace(/^\d+\.\s+/, ''))}</li>`;
          } else {
            flushLists();
            html += `<p>${inlineFmt(trimmed)}</p>`;
          }
        });

        flushTable();
        flushLists();
        return html;
      }

      function vrRenderCardsHtml(cards, moreProjects) {
        let html = '';
        if (Array.isArray(cards) && cards.length) {
          html += '<div class="vr-ai-cards">';
          cards.forEach(c => {
            const imgUrl = c.image && c.image.url ? c.image.url : null;
            html += '<div class="vr-ai-card">';
            if (imgUrl) html += `<img src="${vrEscape(imgUrl)}" alt="${vrEscape(c.name || '')}" loading="lazy">`;
            html += '<div class="vr-ai-card-body">';
            html += `<div class="vr-ai-card-title">${c.url ? `<a href="${vrEscape(c.url)}" target="_blank" rel="noopener noreferrer">${vrEscape(c.name || '')}</a>` : vrEscape(c.name || '')}</div>`;
            html += '<div class="vr-ai-card-meta">';
            if (c.industry) html += `<span>🏭 ${vrEscape(c.industry)}</span>`;
            if (Array.isArray(c.districts) && c.districts.length) html += `<span>📍 ${vrEscape(c.districts.join(', '))}</span>`;
            if (c.area !== null && c.area !== undefined) html += `<span>📐 ${vrEscape(c.area)} ${vrEscape(c.area_unit || 'ha')}</span>`;
            html += '</div><div class="vr-ai-card-actions">';
            if (c.url) html += `<a href="${vrEscape(c.url)}" target="_blank" rel="noopener noreferrer" class="vr-ai-action-btn primary">Chi tiết ↗</a>`;
            if (c.vrtour_url) html += `<a href="${vrEscape(c.vrtour_url)}" target="_blank" rel="noopener noreferrer" class="vr-ai-action-btn">VR 360°</a>`;
            html += '</div>';
            if (Array.isArray(c.resources) && c.resources.length) {
              const valid = c.resources.filter(r => r && r.url);
              const vis = valid.slice(0, 3);
              const hid = valid.slice(3);
              html += '<div class="vr-ai-resources">';
              vis.forEach(r => { html += `<a href="${vrEscape(r.url)}" target="_blank" rel="noopener noreferrer">📄 ${vrEscape(r.title || r.url)}</a>`; });
              if (hid.length) {
                html += `<details><summary style="cursor:pointer;color:#93c5fd;">Xem thêm ${hid.length} tài liệu</summary>`;
                hid.forEach(r => { html += `<div><a href="${vrEscape(r.url)}" target="_blank" rel="noopener noreferrer">📄 ${vrEscape(r.title || r.url)}</a></div>`; });
                html += '</details>';
              }
              html += '</div>';
            }
            html += '</div></div>';
          });
          html += '</div>';
        }
        if (Array.isArray(moreProjects) && moreProjects.length) {
          html += `<details style="margin-top:6px;font-size:11.5px;"><summary style="cursor:pointer;color:#93c5fd;">Xem thêm ${moreProjects.length} dự án</summary><ul>`;
          moreProjects.forEach(p => { if (p) html += `<li><a href="${vrEscape(p.url || '#')}" target="_blank" rel="noopener noreferrer">${vrEscape(p.name || '')}</a></li>`; });
          html += '</ul></details>';
        }
        return html;
      }

      function vrRenderCitationsHtml(citations) {
        if (!Array.isArray(citations) || !citations.length) return '';
        let html = '<div class="vr-ai-citations"><strong>Nguồn:</strong> ';
        html += citations.map(c => {
          const label = vrEscape(c.title || c.source || c.url || 'Tài liệu');
          return c.url ? `<a href="${vrEscape(c.url)}" target="_blank" rel="noopener noreferrer">${label}</a>` : label;
        }).join(' • ');
        html += '</div>';
        return html;
      }

      function vrCreateActionsEl(actions) {
        if (!Array.isArray(actions) || !actions.length) return null;
        const wrap = document.createElement('div');
        wrap.className = 'vr-ai-card-actions';
        wrap.style.marginTop = '8px';
        actions.forEach(act => {
          if (!act || !act.type) return;
          if (act.type === 'contact_form') {
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'vr-ai-action-btn primary';
            btn.textContent = act.label || (vrLocale === 'en' ? 'Send inquiry' : 'Gửi nhu cầu cho Trung tâm');
            btn.addEventListener('click', () => {
              try { localStorage.setItem('ttxt_ai_contact_prefill', JSON.stringify(act.prefill || {})); } catch (_) {}
              window.open(act.url || '/lien-he', '_blank', 'noopener');
            });
            wrap.appendChild(btn);
            return;
          }
          if (act.url) {
            const a = document.createElement('a');
            a.href = act.url;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.className = 'vr-ai-action-btn';
            a.textContent = act.label || 'Xem thêm ↗';
            wrap.appendChild(a);
          }
        });
        return wrap.children.length ? wrap : null;
      }

      function vrAttachFeedbackBar(botEl, msgId) {
        if (!botEl || !msgId || botEl.querySelector('.vr-ai-feedback')) return;
        const bar = document.createElement('div');
        bar.className = 'vr-ai-feedback';
        const makeBtn = (rating, iconHtml) => {
          const b = document.createElement('button');
          b.type = 'button';
          b.className = 'vr-ai-fb-btn';
          b.innerHTML = iconHtml;
          b.addEventListener('click', async () => {
            try {
              const r = await fetch('/chat/feedback', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': vrCsrf },
                body: JSON.stringify({
                  session_id: vrGetSessionId(),
                  message_id: msgId,
                  rating,
                  feedback_type: rating >= 4 ? 'helpful' : 'not_helpful',
                }),
              });
              if (r.ok) {
                bar.querySelectorAll('.vr-ai-fb-btn').forEach(x => x.classList.remove('active'));
                b.classList.add('active');
              }
            } catch (_) {}
          });
          return b;
        };
        bar.appendChild(makeBtn(5, '<i class="far fa-thumbs-up"></i>'));
        bar.appendChild(makeBtn(1, '<i class="far fa-thumbs-down"></i>'));
        botEl.appendChild(bar);
      }

      function vrScrollToTopOf(el) {
        if (!el || !vrMsgs) return;
        vrMsgs.scrollTo({ top: Math.max(0, el.offsetTop - 10), behavior: 'smooth' });
      }

      function vrAppendMsg(cls, text) {
        const div = document.createElement('div');
        div.className = 'vr-ai-msg ' + cls;
        if (cls === 'bot') {
          const body = document.createElement('div');
          body.className = 'vr-ai-md-body';
          const rendered = vrRenderMarkdown(text);
          body.innerHTML = rendered;
          if (rendered.includes('vr-ai-table')) div.classList.add('has-table');
          div.appendChild(body);
        } else {
          div.textContent = text;
        }
        vrMsgs.appendChild(div);
        vrMsgs.scrollTop = vrMsgs.scrollHeight;
        return div;
      }

      // A3: Tự động theo dõi đổi cảnh bên trong iframe VR Tour cùng origin để gửi vrtour:sceneChanged
      const vrMainFrame = document.getElementById('vrMainFrame');
      let vrLastDetectedScene = null;
      function vrDetectIframeScene() {
        if (!vrMainFrame) return;
        try {
          const fw = vrMainFrame.contentWindow;
          if (!fw) return;
          let idx = null;
          if (fw.tour && typeof fw.tour.getSelectedMediaIndex === 'function') {
            idx = parseInt(fw.tour.getSelectedMediaIndex(), 10);
          } else if (fw.tour && fw.tour.player && typeof fw.tour.player.getById === 'function') {
            const p = fw.tour.player;
            if (typeof p.getSelectedMediaIndex === 'function') idx = parseInt(p.getSelectedMediaIndex(), 10);
          }
          if ((idx === null || Number.isNaN(idx)) && fw.location && fw.location.search) {
            const sp = new URLSearchParams(fw.location.search);
            const mi = sp.get('media-index');
            if (mi !== null && mi !== '') idx = parseInt(mi, 10);
          }
          if (idx !== null && !Number.isNaN(idx) && idx !== vrLastDetectedScene) {
            vrLastDetectedScene = idx;
            vrAiSetScene(idx);
            window.postMessage({ type: 'vrtour:sceneChanged', scene: idx }, '*');
          }
        } catch (_) {
          // Cross-origin iframe: chỉ nhận qua postMessage từ tour
        }
      }
      if (vrMainFrame) {
        vrMainFrame.addEventListener('load', () => {
          vrDetectIframeScene();
          try {
            const fw = vrMainFrame.contentWindow;
            if (fw && fw.tour && fw.tour.player && typeof fw.tour.player.bind === 'function') {
              fw.tour.player.bind('mediaChanged', vrDetectIframeScene);
            }
          } catch (_) {}
        });
        setInterval(vrDetectIframeScene, 1500);
      }

      function vrAiSetScene(sceneIdx) {
        if (Number.isNaN(sceneIdx) || sceneIdx < 0) return;
        vrActiveScene = sceneIdx;
        if (vrSceneSelect) {
          const matched = vrScenesData.find(item => Array.isArray(item.scenes) && item.scenes.includes(sceneIdx));
          if (matched) {
            vrSceneSelect.value = String(matched.scenes[0]);
            vrRenderSceneNarration(matched);
          }
        }
      }

      function vrRenderSceneNarration(item) {
        if (!item) return;
        vrNarration.textContent = item.narration || '';
        if (item.audio) {
          vrAudio.onerror = () => { vrAudio.style.display = 'none'; };
          vrAudio.src = item.audio;
          vrAudio.style.display = 'block';
        } else {
          vrAudio.removeAttribute('src');
          vrAudio.style.display = 'none';
        }
      }

      async function vrInitAi() {
        if (vrAiInited) return;
        vrAiInited = true;

        // 1. Load scenes narration
        try {
          const scRes = await fetch(`/chat/projects/${vrProjectId}/scenes?language=${vrLocale}`);
          if (scRes.ok) {
            const scData = await scRes.json();
            if (Array.isArray(scData.items) && scData.items.length > 0) {
              vrScenesData = scData.items;
              vrSceneSelect.innerHTML = '';
              scData.items.forEach((item, idx) => {
                const opt = document.createElement('option');
                const firstScene = Array.isArray(item.scenes) && item.scenes.length ? item.scenes[0] : idx;
                opt.value = String(firstScene);
                opt.textContent = item.title || `Phân cảnh ${firstScene + 1}`;
                vrSceneSelect.appendChild(opt);
              });
              vrActiveScene = parseInt(vrSceneSelect.value, 10) || 0;
              vrRenderSceneNarration(scData.items[0]);
              vrSceneBar.classList.add('visible');
            }
          }
        } catch (e) {}

        // 2. Load page-scenario greeting for vrtour
        try {
          const psRes = await fetch(`/chat/page-scenario?page=vrtour&project_id=${vrProjectId}&language=${vrLocale}`);
          if (psRes.ok) {
            const ps = await psRes.json();
            if (ps.greeting) vrAppendMsg('bot', ps.greeting);
            if (Array.isArray(ps.suggested_questions) && ps.suggested_questions.length) {
              vrSuggestions.innerHTML = '';
              ps.suggested_questions.forEach(q => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'vr-ai-chip';
                b.textContent = q;
                b.addEventListener('click', () => { vrSendMessageText(q); });
                vrSuggestions.appendChild(b);
              });
              vrSuggestions.style.display = 'flex';
            }
          }
        } catch (e) {}
      }

      if (vrSceneSelect) {
        vrSceneSelect.addEventListener('change', function () {
          const val = parseInt(this.value, 10);
          vrActiveScene = Number.isNaN(val) ? 0 : val;
          const matched = vrScenesData.find(it => Array.isArray(it.scenes) && it.scenes.includes(vrActiveScene));
          vrRenderSceneNarration(matched);
        });
      }

      if (vrToggleBtn) {
        vrToggleBtn.addEventListener('click', function () {
          vrDrawer.classList.toggle('open');
          if (vrDrawer.classList.contains('open')) {
            vrInitAi();
            vrInput.focus();
          }
        });
      }
      if (vrCloseBtn) {
        vrCloseBtn.addEventListener('click', () => {
          vrDrawer.classList.remove('open');
          vrDrawer.classList.remove('expanded');
        });
      }
      const vrExpandBtn = document.getElementById('vrAiExpandBtn');
      if (vrExpandBtn) {
        vrExpandBtn.addEventListener('click', () => {
          vrDrawer.classList.toggle('expanded');
          const ic = vrExpandBtn.querySelector('i');
          if (ic) ic.className = vrDrawer.classList.contains('expanded') ? 'fal fa-compress-alt' : 'fal fa-expand-alt';
        });
      }

      async function vrSendMessageText(rawText) {
          const msg = String(rawText || '').trim();
          if (!msg) return;
          vrAppendMsg('user', msg);
          vrInput.value = '';
          vrSendBtn.disabled = true;
          vrSuggestions.style.display = 'none';

          const statusEl = vrAppendMsg('status', vrLocale === 'en' ? 'Answering…' : 'Đang trả lời…');

          try {
            const res = await fetch('/chat', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'Accept': 'text/event-stream, application/json',
                'X-CSRF-TOKEN': vrCsrf,
              },
              body: JSON.stringify({
                session_id: vrGetSessionId(),
                message: msg,
                language: 'auto',
                stream: true,
                page: 'vrtour',
                project_id: vrProjectId,
                scene: vrActiveScene,
                link_style: 'buttons',
              }),
            });

            const ct = (res.headers.get('Content-Type') || '').toLowerCase();
            if (!res.ok || ct.includes('application/json')) {
              statusEl.remove();
              const d = await res.json().catch(() => ({}));
              const botEl = vrAppendMsg('bot', d.response || d.message || d.detail || 'Không thể kết nối Trợ lý AI.');
              if (d.cards || d.more_projects) botEl.insertAdjacentHTML('beforeend', vrRenderCardsHtml(d.cards, d.more_projects));
              if (d.citations) botEl.insertAdjacentHTML('beforeend', vrRenderCitationsHtml(d.citations));
              const actEl = vrCreateActionsEl(d.actions);
              if (actEl) botEl.appendChild(actEl);
              if (d.message_id) vrAttachFeedbackBar(botEl, d.message_id);
              vrScrollToTopOf(botEl);
              vrSendBtn.disabled = false;
              return;
            }

            const reader = res.body.getReader();
            const decoder = new TextDecoder();
            let buf = '', ans = '', botEl = null;

            while (true) {
              const { value, done } = await reader.read();
              if (done) break;
              buf += decoder.decode(value, { stream: true });
              const lines = buf.split('\n');
              buf = lines.pop();
              for (const raw of lines) {
                const line = raw.trim();
                if (!line.startsWith('data:')) continue;
                let ev;
                try { ev = JSON.parse(line.slice(5).trim()); } catch (_) { continue; }
                const meta = ev.metadata || {};
                if (ev.type === 'queued' || (ev.type === 'status' && ['searching', 'waiting', 'answering', 'interrupted'].includes(meta.state))) {
                  statusEl.textContent = meta.message || (vrLocale === 'en' ? 'Answering…' : 'Đang trả lời…');
                } else if (ev.type === 'token') {
                  if (statusEl.parentNode) statusEl.remove();
                  ans += (ev.content || '');
                  if (!botEl) botEl = vrAppendMsg('bot', '');
                  const mdBody = botEl.querySelector('.vr-ai-md-body');
                  if (mdBody) {
                    const rendered = vrRenderMarkdown(ans);
                    mdBody.innerHTML = rendered;
                    if (rendered.includes('vr-ai-table')) botEl.classList.add('has-table');
                  }
                } else if (ev.type === 'done') {
                  if (statusEl.parentNode) statusEl.remove();
                  if (!botEl) botEl = vrAppendMsg('bot', ans);
                  const cardsHtml = vrRenderCardsHtml(meta.cards, meta.more_projects);
                  if (cardsHtml) botEl.insertAdjacentHTML('beforeend', cardsHtml);
                  const citHtml = vrRenderCitationsHtml(meta.citations);
                  if (citHtml) botEl.insertAdjacentHTML('beforeend', citHtml);
                  const actEl = vrCreateActionsEl(meta.actions);
                  if (actEl) botEl.appendChild(actEl);
                  if (meta.message_id) vrAttachFeedbackBar(botEl, meta.message_id);
                  if (Array.isArray(meta.suggested_actions) && meta.suggested_actions.length) {
                    vrSuggestions.innerHTML = '';
                    meta.suggested_actions.forEach(a => {
                      const label = typeof a === 'string' ? a : (a.label || a.text || '');
                      if (!label) return;
                      const b = document.createElement('button');
                      b.type = 'button';
                      b.className = 'vr-ai-chip';
                      b.textContent = label;
                      b.addEventListener('click', () => vrSendMessageText(label));
                      vrSuggestions.appendChild(b);
                    });
                    vrSuggestions.style.display = 'flex';
                  }
                  vrScrollToTopOf(botEl);
                } else if (ev.type === 'error') {
                  if (statusEl.parentNode) statusEl.remove();
                  vrAppendMsg('bot', meta.message || 'Lỗi kết nối Trợ lý AI.');
                }
              }
            }
            if (statusEl.parentNode) statusEl.remove();
          } catch (err) {
            if (statusEl.parentNode) statusEl.remove();
            vrAppendMsg('bot', 'Không thể kết nối Trợ lý AI.');
          }
          vrSendBtn.disabled = false;
      }

      if (vrForm) {
        vrForm.addEventListener('submit', function (e) {
          e.preventDefault();
          vrSendMessageText(vrInput.value);
        });
      }
    })();
  </script>
</body>
</html>
