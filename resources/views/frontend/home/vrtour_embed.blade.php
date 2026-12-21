<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'vi' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{{ $project->name }} - VR Tour 360° | Đầu tư Hà Nội</title>
  <style>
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
      justify-content: space-between;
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
  </style>
</head>
<body>
  <div class="vr-stage" id="vrStage">
    @if(!empty($embedOptions['controls']))
      <div class="vr-topbar">
        <a class="vr-pill" href="{{ route('project_detail', ['slug' => $project->slug]) }}" target="_blank" rel="noopener">
          <span style="width:8px;height:8px;border-radius:50%;background:#22c55e;display:inline-block;"></span>
          <span class="vr-pill__title">{{ $project->name }}</span>
        </a>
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
      });
    })();
  </script>
</body>
</html>
