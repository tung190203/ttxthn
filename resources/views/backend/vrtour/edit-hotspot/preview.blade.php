<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Xem trước: {{ $vrtour->name ?? ($vrtour->title ?? 'VRTour') }}</title>
    <style>
        html,
        body,
        #pano {
            margin: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            background: #202020;
            font-family: system-ui, sans-serif;
        }

        #title,
        #toolbar,
        #message {
            position: fixed;
            z-index: 10;
            color: #fff;
            background: rgba(0, 0, 0, .6);
            border-radius: 8px;
        }

        #title {
            top: 12px;
            left: 12px;
            max-width: calc(100% - 48px);
            padding: 8px 14px;
            font-size: 14px;
        }

        #toolbar {
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            padding: 8px;
            white-space: nowrap;
        }

        #toolbar button {
            padding: 8px 14px;
            border: 1px solid #fff;
            border-radius: 6px;
            color: #fff;
            background: transparent;
            cursor: pointer;
        }

        #toolbar button.active {
            border-color: #007bff;
            background: #007bff;
        }

        #toolbar button:disabled {
            opacity: .4;
            cursor: default;
        }

        #message {
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            padding: 12px 20px;
        }

        .marker {
            user-select: none;
            cursor: pointer;
        }

        .marker img {
            display: block;
            max-width: none;
        }

        .marker.thumb {
            pointer-events: none;
            visibility: hidden;
        }

        .label {
            display: block;
            padding: 4px 8px;
            background: #007bff;
            color: #fff;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            transform: translate(-50%, -50%);
        }
    </style>
</head>

<body>
    <div id="pano"></div>
    <div id="title">{{ $vrtour->name ?? ($vrtour->title ?? 'VRTour') }}</div>
    <div id="message">Đang tải...</div>

    <div id="toolbar">
        <button type="button" id="btnVn" disabled>▶ Tiếng Việt</button>
        <button type="button" id="btnEn" disabled>▶ Tiếng Anh</button>
        <button type="button" id="btnFull">⛶ Toàn màn hình</button>
    </div>

    @php
        $params = ['vrtour_id' => $vrtour->id, 'panorama_id' => $panorama_id];

        $urls = [
            'data' => route('backend_vrtour_edit_hotspot_getdata', $params),
            'media' => route('backend_vrtour_edit_hotspot_media', ['vrtour_id' => $vrtour->id, 'file' => '__FILE__']),
            'tile' => route('backend_vrtour_edit_hotspot_tile', $params + [
                'face' => '__F__',
                'level' => '__L__',
                'row' => '__R__',
                'column' => '__C__',
            ]),
        ];
    @endphp

    <script src="{{ asset('backend1/js/marzipano.js') }}"></script>
    <script>
        (function() {
            const urls = @json($urls);
            const RADIUS = 1000;
            const GAP = 8;
            const message = document.getElementById('message');

            const toRad = deg => Number(deg || 0) * Math.PI / 180;
            const toPosition = item => ({
                yaw: toRad(item.yaw),
                pitch: -toRad(item.pitch)
            });
            const isThumb = h => !h.hidden && String(h.enabled) === 'false';

            /* ---------- Panorama ---------- */

            function createScene(viewer, panorama) {
                const levels = [...panorama.frames[0].cube.levels].sort((a, b) => a.height - b.height);
                const folders = levels.map(l => decodeURIComponent(l.url).match(/\{face\}\/(\d+)\//)[1]);
                const initial = panorama.initialPosition || {};

                return viewer.createScene({
                    geometry: new Marzipano.CubeGeometry(levels.map(l => ({
                        size: l.height,
                        tileSize: l.height / l.rowCount
                    }))),
                    source: new Marzipano.ImageUrlSource(tile => ({
                        url: urls.tile
                            .replace('__F__', tile.face)
                            .replace('__L__', folders[tile.z])
                            .replace('__R__', tile.y)
                            .replace('__C__', tile.x)
                    })),
                    view: new Marzipano.RectilinearView({
                        ...toPosition(initial),
                        fov: toRad(initial.hfov || 100)
                    })
                });
            }

            /* ---------- Hotspot ---------- */

            function markerSize(item) {
                const hfov = Number(item.hfov);
                const imageWidth = Number(item.imageWidth) || 50;
                const imageHeight = Number(item.imageHeight) || 50;
                const width = hfov ?
                    2 * RADIUS * Math.tan(toRad(hfov) / 2) :
                    (isThumb(item) ? imageWidth * 0.3 : 50);

                return {
                    width,
                    height: width * imageHeight / imageWidth
                };
            }

            function createMarker(scene, item, pin) {
                const anchor = pin || item;
                const usePerspective = Number(anchor.hfov) > 0;
                const element = document.createElement('div');
                let content;

                element.className = isThumb(item) ? 'marker thumb' : 'marker';
                element.title = item.tooltip || item.label || '';

                if (item.imageUrl && item.imageUrl.trim()) {
                    const {
                        width,
                        height
                    } = markerSize(item);
                    const lift = pin ? (markerSize(pin).height + height) / 2 + GAP : 0;

                    content = document.createElement('img');
                    content.src = urls.media.replace('__FILE__', item.imageUrl.split('?')[0].split('/').pop());
                    content.draggable = false;
                    content.style.width = `${width}px`;
                    content.style.height = `${height}px`;
                    content.style.transform = usePerspective ?
                        `translateY(${-lift}px)` : `translate(-50%, calc(-50% - ${lift}px))`;
                } else {
                    content = document.createElement('span');
                    content.className = 'label';
                    content.textContent = item.label || item.tooltip || item.id;
                }

                element.appendChild(content);
                scene.hotspotContainer().createHotspot(
                    element,
                    toPosition(anchor),
                    usePerspective ? {
                        perspective: {
                            radius: RADIUS
                        }
                    } : {}
                );

                return element;
            }

            function createHotspots(scene, hotspots) {
                const pins = hotspots.filter(h => !h.hidden && !isThumb(h));
                const thumbs = new Map(); // id ghim => ảnh hover

                // Ưu tiên bản tiếng Việt khi một ghim có nhiều ảnh
                hotspots.filter(isThumb)
                    .sort((a, b) => /-en$/.test(a.label) - /-en$/.test(b.label))
                    .forEach(child => {
                        const pin = pins.find(p =>
                            Math.abs((p.yaw - child.yaw + 540) % 360 - 180) < 1 &&
                            Math.abs(p.pitch - child.pitch) < 8);

                        if (pin && !thumbs.has(pin.id)) thumbs.set(pin.id, {
                            child,
                            pin
                        });
                    });

                const thumbElements = new Map();
                thumbs.forEach(({ child, pin }, id) => {
                    const isArea = /^hatt-hover/i.test(child.label);
                    thumbElements.set(id, createMarker(scene, child, isArea ? null : pin));
                });

                let pinnedId = null; // ảnh được giữ lại khi bấm (dùng cho cảm ứng)
                let hoverId = null;
                const refresh = () => thumbElements.forEach((element, id) => {
                    element.style.visibility = id === (hoverId || pinnedId) ? 'visible' : 'hidden';
                });

                pins.forEach(pin => {
                    const element = createMarker(scene, pin);

                    element.addEventListener('pointerenter', e => {
                        if (e.pointerType !== 'mouse') return;
                        hoverId = pin.id;
                        refresh();
                    });
                    element.addEventListener('pointerleave', () => {
                        hoverId = null;
                        refresh();
                    });
                    element.addEventListener('click', () => {
                        pinnedId = pinnedId === pin.id ? null : pin.id;
                        refresh();
                    });
                });
            }

            /* ---------- Audio và toàn màn hình ---------- */

            function setupAudio(data) {
                const players = [];

                [
                    ['btnVn', data?.vn, 'Tiếng Việt'],
                    ['btnEn', data?.en, 'Tiếng Anh']
                ].forEach(([id, url, name]) => {
                    if (!url) return;

                    const button = document.getElementById(id);
                    const audio = new Audio();
                    audio.preload = 'none';
                    audio.src = url;

                    // Giao diện nút luôn đi theo trạng thái thật của audio
                    const sync = () => {
                        button.classList.toggle('active', !audio.paused);
                        button.textContent = `${audio.paused ? '▶' : '⏸'} ${name}`;
                    };
                    ['play', 'pause', 'ended'].forEach(event => audio.addEventListener(event, sync));

                    button.disabled = false;
                    button.addEventListener('click', () => {
                        if (!audio.paused) {
                            audio.pause();
                            audio.currentTime = 0;
                            return;
                        }

                        players.forEach(other => other.pause()); // chỉ phát một ngôn ngữ
                        audio.play().catch(() => alert('Không thể phát audio.'));
                    });
                    players.push(audio);
                });
            }

            const fullButton = document.getElementById('btnFull');
            fullButton.hidden = !document.fullscreenEnabled;
            fullButton.addEventListener('click', () => {
                if (document.fullscreenElement) document.exitFullscreen();
                else document.documentElement.requestFullscreen();
            });
            document.addEventListener('fullscreenchange', () => {
                fullButton.textContent = document.fullscreenElement ? '✕ Thoát toàn màn hình' : '⛶ Toàn màn hình';
            });

            /* ---------- Tải dữ liệu ---------- */

            fetch(urls.data, {
                    headers: {
                        Accept: 'application/json'
                    }
                })
                .then(response => {
                    if (!response.ok) throw new Error(response.status);
                    return response.json();
                })
                .then(res => {
                    const viewer = new Marzipano.Viewer(document.getElementById('pano'));
                    const scene = createScene(viewer, res.panorama);

                    scene.switchTo();
                    createHotspots(scene, res.hotspots || []);
                    setupAudio(res.audio);

                    if (res.panorama.label) {
                        document.getElementById('title').textContent += ` · ${res.panorama.label}`;
                    }
                    message.remove();
                })
                .catch(error => {
                    console.error(error);
                    message.textContent = 'Không thể tải dữ liệu Panorama.';
                });
        })();
    </script>
</body>

</html>