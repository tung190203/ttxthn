<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'en' ? 'en' : 'vi' }}">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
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
    /* VR Tour AI Assistant overlay (v2 section 3.6) */
    .vr-ai-fab {
      position: absolute;
      right: 16px;
      bottom: 16px;
      z-index: 30;
      display: inline-flex;
      align-items: center;
      gap: 7px;
      background: linear-gradient(135deg, #2563eb, #1d4ed8);
      color: #fff;
      border: 1px solid rgba(255,255,255,0.22);
      border-radius: 999px;
      padding: 10px 16px;
      font-size: 13px;
      font-weight: 600;
      cursor: pointer;
      box-shadow: 0 8px 24px rgba(37, 99, 235, 0.45);
    }
    .vr-ai-drawer {
      position: absolute;
      right: 16px;
      bottom: 68px;
      z-index: 35;
      width: min(370px, calc(100vw - 32px));
      height: min(500px, calc(100vh - 110px));
      background: rgba(15, 23, 42, 0.95);
      backdrop-filter: blur(12px);
      border: 1px solid rgba(148, 163, 184, 0.28);
      border-radius: 14px;
      display: none;
      flex-direction: column;
      overflow: hidden;
      box-shadow: 0 16px 40px rgba(0,0,0,0.5);
    }
    .vr-ai-drawer.open { display: flex; }
    .vr-ai-head {
      padding: 10px 14px;
      background: rgba(30, 41, 59, 0.95);
      border-bottom: 1px solid rgba(148, 163, 184, 0.2);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      font-size: 13px;
      font-weight: 600;
    }
    .vr-ai-scene-bar {
      padding: 8px 12px;
      background: rgba(30, 58, 138, 0.35);
      border-bottom: 1px solid rgba(148, 163, 184, 0.18);
      font-size: 12px;
      display: none;
      flex-direction: column;
      gap: 6px;
    }
    .vr-ai-scene-bar.visible { display: flex; }
    .vr-ai-narration {
      font-size: 11.5px;
      color: #cbd5e1;
      max-height: 70px;
      overflow-y: auto;
      line-height: 1.4;
      white-space: pre-line;
    }
    .vr-ai-msgs {
      flex: 1;
      overflow-y: auto;
      padding: 12px;
      display: flex;
      flex-direction: column;
      gap: 8px;
      font-size: 13px;
    }
    .vr-ai-msg {
      max-width: 90%;
      padding: 8px 11px;
      border-radius: 10px;
      line-height: 1.45;
      word-break: break-word;
    }
    .vr-ai-msg.user {
      align-self: flex-end;
      background: #2563eb;
      color: #fff;
    }
    .vr-ai-msg.bot {
      align-self: flex-start;
      background: rgba(30, 41, 59, 0.95);
      border: 1px solid rgba(148, 163, 184, 0.22);
      color: #f1f5f9;
    }
    .vr-ai-msg.status {
      align-self: flex-start;
      font-size: 11.5px;
      color: #93c5fd;
      background: transparent;
      padding: 2px 4px;
    }
    .vr-ai-suggestions {
      padding: 6px 10px;
      display: flex;
      flex-wrap: wrap;
      gap: 5px;
      border-top: 1px solid rgba(148, 163, 184, 0.16);
    }
    .vr-ai-chip {
      background: rgba(37, 99, 235, 0.2);
      border: 1px solid rgba(96, 165, 250, 0.35);
      color: #dbeafe;
      border-radius: 999px;
      padding: 4px 9px;
      font-size: 11.5px;
      cursor: pointer;
    }
    .vr-ai-chip:hover { background: rgba(37, 99, 235, 0.45); }
    .vr-ai-form {
      display: flex;
      gap: 6px;
      padding: 8px 10px;
      border-top: 1px solid rgba(148, 163, 184, 0.2);
      background: rgba(15, 23, 42, 0.98);
    }
    .vr-ai-form input {
      flex: 1;
      background: rgba(30, 41, 59, 0.9);
      border: 1px solid rgba(148, 163, 184, 0.28);
      color: #fff;
      border-radius: 8px;
      padding: 7px 10px;
      font-size: 12.5px;
      outline: none;
    }
    .vr-ai-form button {
      background: #2563eb;
      color: #fff;
      border: 0;
      border-radius: 8px;
      padding: 7px 12px;
      font-size: 12.5px;
      font-weight: 600;
      cursor: pointer;
    }
    .vr-ai-form button:disabled { opacity: 0.55; cursor: not-allowed; }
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

    <!-- VR Tour AI Assistant (v2 section 3.6) -->
    <button type="button" class="vr-ai-fab" id="vrAiToggleBtn" title="Trợ lý AI VR Tour">
      <span>🤖</span>
      <span>{{ app()->getLocale() === 'en' ? 'AI Guide' : 'Trợ lý AI' }}</span>
    </button>
    <div class="vr-ai-drawer" id="vrAiDrawer">
      <div class="vr-ai-head">
        <span>🤖 {{ app()->getLocale() === 'en' ? 'VR Tour AI Guide' : 'Trợ lý AI trong VR Tour' }}</span>
        <button type="button" id="vrAiCloseBtn" style="background:none;border:0;color:#94a3b8;font-size:18px;cursor:pointer;">&times;</button>
      </div>
      <div class="vr-ai-scene-bar" id="vrAiSceneBar">
        <div style="display:flex;align-items:center;gap:6px;">
          <label for="vrAiSceneSelect" style="color:#93c5fd;white-space:nowrap;">Phân cảnh:</label>
          <select id="vrAiSceneSelect" class="vr-select" style="flex:1;max-width:none;padding:4px 8px;"></select>
        </div>
        <div class="vr-ai-narration" id="vrAiNarration"></div>
        <audio id="vrAiAudio" controls style="width:100%;height:28px;display:none;"></audio>
      </div>
      <div class="vr-ai-msgs" id="vrAiMsgs"></div>
      <div class="vr-ai-suggestions" id="vrAiSuggestions" style="display:none;"></div>
      <form class="vr-ai-form" id="vrAiForm">
        <input type="text" id="vrAiInput" placeholder="{{ app()->getLocale() === 'en' ? 'Ask about this scene or project...' : 'Hỏi về cảnh này hoặc dự án...' }}" autocomplete="off">
        <button type="submit" id="vrAiSendBtn">{{ app()->getLocale() === 'en' ? 'Send' : 'Gửi' }}</button>
      </form>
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
        return String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
      }

      function vrAppendMsg(cls, text) {
        const div = document.createElement('div');
        div.className = 'vr-ai-msg ' + cls;
        div.textContent = text;
        vrMsgs.appendChild(div);
        vrMsgs.scrollTop = vrMsgs.scrollHeight;
        return div;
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
                b.onclick = () => { vrInput.value = q; vrForm.dispatchEvent(new Event('submit')); };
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
        vrCloseBtn.addEventListener('click', () => vrDrawer.classList.remove('open'));
      }

      if (vrForm) {
        vrForm.addEventListener('submit', async function (e) {
          e.preventDefault();
          const msg = vrInput.value.trim();
          if (!msg) return;
          vrAppendMsg('user', msg);
          vrInput.value = '';
          vrSendBtn.disabled = true;
          vrSuggestions.style.display = 'none';

          const statusEl = vrAppendMsg('status', vrLocale === 'en' ? 'Searching project & scene info…' : 'Đang tra cứu thông tin phân cảnh & dự án…');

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
              vrAppendMsg('bot', d.response || d.message || d.detail || 'Không thể kết nối Trợ lý AI.');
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
                  statusEl.textContent = meta.message || '';
                } else if (ev.type === 'token') {
                  if (statusEl.parentNode) statusEl.remove();
                  ans += (ev.content || '');
                  if (!botEl) botEl = vrAppendMsg('bot', '');
                  botEl.textContent = ans;
                  vrMsgs.scrollTop = vrMsgs.scrollHeight;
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
        });
      }
    })();
  </script>
</body>
</html>
