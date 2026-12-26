@extends('backend.index')
@section('title', 'Chỉnh sửa vị trí Hotspot')

@section('breadcrumb')
    <li class="breadcrumb-item">
        <a href="{{ route('backend_vrtour_hotspot_index') }}">Hotspot</a>
    </li>
    <li class="breadcrumb-item active">Chỉnh sửa vị trí</li>
@endsection

@section('content')
    @php
        $user = auth('web')->user();
        $params = ['vrtour_id' => $vrtour->id, 'panorama_id' => $panorama_id];

        $urls = [
            'data' => route('backend_vrtour_edit_hotspot_getdata', $params),
            'save' => route('backend_vrtour_edit_hotspot_save', $params),
            'reset' => route('backend_vrtour_edit_hotspot_reset', $params),
            'review' => route('backend_vrtour_edit_hotspot_review', $params),
            'media' => route('backend_vrtour_edit_hotspot_media', ['vrtour_id' => $vrtour->id, 'file' => '__FILE__']),
            'tile' => route('backend_vrtour_edit_hotspot_tile', $params + [
                'face' => '__F__',
                'level' => '__L__',
                'row' => '__R__',
                'column' => '__C__',
            ]),
        ];
    @endphp

    <style>
        #pano-viewer {
            height: 620px;
            position: relative;
            background: #202020;
        }

        #hotspotList {
            height: 300px;
            overflow-y: auto;
        }

        .hotspot-marker {
            cursor: grab;
            touch-action: none;
            user-select: none;
        }

        .hotspot-marker img {
            display: block;
            max-width: none;
        }

        .hotspot-label {
            display: block;
            padding: 4px 8px;
            color: #fff;
            background: #007bff;
            border-radius: 4px;
            font-size: 12px;
            white-space: nowrap;
            transform: translate(-50%, -50%);
        }
    </style>

    <section class="content">
        <div class="container-fluid">
            @include('backend.vrtour.edit-hotspot._review')

            <div class="card card-outline card-primary">
                <div class="card-body py-2 d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <strong>{{ $vrtour->name ?? ($vrtour->title ?? 'VRTour') }}</strong>
                        <div class="small text-muted">
                            Panorama: <span id="panoName">Đang tải...</span>.
                            Số Hotspot: <span id="hotspotCount">0</span>
                        </div>
                    </div>
                    <div class="mt-2 mt-md-0 ml-auto">
                        @if ($user->is_super_admin || $user->is_approve)
                            <button type="button" class="btn btn-secondary btn-sm" id="btnReset">
                                <i class="fas fa-undo"></i> Khôi phục
                            </button>
                        @endif
                        <button type="button" class="btn btn-primary btn-sm" id="btnSave" disabled>
                            <i class="fas fa-save mr-1"></i> Lưu tọa độ
                        </button>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card">
                        <div class="card-body p-2">
                            <div id="pano-viewer"></div>
                        </div>
                        <div class="card-footer py-2 small text-muted">
                            Kéo Hotspot trên ảnh để đổi vị trí, sau đó bấm Lưu tọa độ.
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body text-center py-3">
                            <a href="{{ route('backend_vrtour_edit_hotspot_preview', $params) }}" target="_blank"
                                rel="noopener noreferrer" class="btn btn-primary">
                                <i class="fas fa-eye mr-1"></i> Xem trước dự án
                            </a>
                            <div class="small text-muted mt-2">
                                Xem Panorama 360, Hotspot và Audio theo dữ liệu hiện tại.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="font-weight-bold mb-3">
                                <i class="fas fa-volume-up mr-1"></i> Audio Panorama
                            </h6>

                            @foreach (['Vn' => 'Tiếng Việt', 'En' => 'Tiếng Anh'] as $key => $language)
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span>{{ $language }}</span>
                                    <button type="button" class="btn btn-outline-primary btn-sm"
                                        id="btnAudio{{ $key }}" disabled>
                                        <i class="fas fa-play mr-1"></i> Bật
                                    </button>
                                    <audio id="audio{{ $key }}" preload="none"></audio>
                                </div>
                            @endforeach

                            <small class="text-muted d-block" id="audioNote">Audio mặc định đang tắt.</small>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body p-2">
                            <input type="search" id="hotspotSearch" class="form-control form-control-sm mb-2"
                                placeholder="Tìm Hotspot...">
                            <div id="hotspotList"></div>
                        </div>
                    </div>

                    <div class="card">
                        <div class="card-body">
                            <h6 class="font-weight-bold" id="selectedName">Chưa chọn Hotspot</h6>
                            <div id="thumbNote" class="small text-muted mb-2">
                                Rê chuột vào ghim để xem ảnh thông tin.
                            </div>
                            <div class="form-row">
                                <div class="col">
                                    <label for="hotspotYaw">Yaw</label>
                                    <input type="number" id="hotspotYaw" class="form-control form-control-sm"
                                        step="any" disabled>
                                </div>
                                <div class="col">
                                    <label for="hotspotPitch">Pitch</label>
                                    <input type="number" id="hotspotPitch" class="form-control form-control-sm"
                                        step="any" disabled>
                                </div>
                            </div>
                            <button type="button" id="btnApply" class="btn btn-success btn-sm btn-block mt-3" disabled>
                                Cập nhật tọa độ
                            </button>
                            <button type="button" id="btnToggle" class="btn btn-warning btn-sm btn-block mt-2" disabled>
                                Ẩn Hotspot
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('script')
    <script src="{{ asset('backend1/js/marzipano.js') }}"></script>
    <script>
        $(function() {
            const urls = @json($urls);
            const headers = {
                'X-CSRF-TOKEN': @json(csrf_token())
            };
            const viewerElement = document.getElementById('pano-viewer');
            const RADIUS = 1000;
            const GAP = 8; // khoảng cách giữa đáy ảnh và đỉnh ghim

            let viewer, scene, panoramaId;
            let hotspots = [];
            let markers = {};
            let selectedId = null;
            let hoverId = null;
            let revision = 0;

            /* ---------- Tiện ích ---------- */

            // Dữ liệu dùng độ (pitch dương hướng lên), Marzipano dùng radian (ngược lại)
            const toRad = deg => Number(deg || 0) * Math.PI / 180;
            const toDeg = rad => Number((rad * 180 / Math.PI).toFixed(6));
            const toPosition = item => ({
                yaw: toRad(item.yaw),
                pitch: -toRad(item.pitch)
            });
            const normalizeYaw = yaw => ((yaw + 540) % 360) - 180;

            const findHotspot = id => hotspots.find(h => h.id === id);
            const childrenOf = id => hotspots.filter(h => h.parentId === id);
            const isExtra = h => !h.hidden && String(h.enabled) === 'false'; // ảnh hover
            // Ảnh tô vùng phải nằm đúng tọa độ của nó, không neo theo ghim
            const isAreaImage = h => /^hatt-hover/i.test(h.label);
            const pinOf = h => (isExtra(h) && h.parentId && !isAreaImage(h) ? findHotspot(h.parentId) : null);
            const nameOf = h => [h.label, h.tooltip].filter(Boolean).join(': ') || h.id;
            const hasImage = h => typeof h.imageUrl === 'string' && h.imageUrl.trim() !== '';
            const imageUrl = h => urls.media.replace('__FILE__', h.imageUrl.split('?')[0].split('/').pop());
            const errorMessage = (xhr, fallback) => xhr.responseJSON?.message || fallback;

            const postJson = (url, data) => $.ajax({
                url,
                headers,
                type: 'POST',
                contentType: 'application/json',
                data: JSON.stringify(data)
            });

            function markerSize(item) {
                const hfov = Number(item.hfov);
                const imageWidth = Number(item.imageWidth) || 50;
                const imageHeight = Number(item.imageHeight) || 50;
                const width = hfov ?
                    2 * RADIUS * Math.tan(toRad(hfov) / 2) :
                    (isExtra(item) ? imageWidth * 0.3 : 50);

                return {
                    width,
                    height: width * imageHeight / imageWidth
                };
            }

            /* ---------- Tải dữ liệu và dựng Panorama ---------- */

            function loadData() {
                $.getJSON(urls.data)
                    .done(function(res) {
                        panoramaId = res.panorama?.id;

                        if (!panoramaId) {
                            toastr.error('Không xác định được Panorama của dự án.');
                            return;
                        }

                        hotspots = res.hotspots || [];
                        revision = res.revision;
                        selectedId = hoverId = null;
                        linkThumbs();
                        setupAudio(res.audio);

                        $('#panoName').text(res.panorama.label || panoramaId);
                        $('#hotspotCount').text(hotspots.length);
                        resetSelectionPanel();
                        renderList();
                        initViewer(res.panorama);
                        $('#btnSave').prop('disabled', !res.canEdit);

                        HotspotReview.render(res, {
                            scene,
                            toPosition,
                            headers,
                            url: urls.review,
                            panoramaId,
                            panorama_id: panoramaId,
                            el: viewerElement,
                            find: findHotspot,
                            select: selectHotspot,
                            reload: loadData
                        });
                    })
                    .fail(xhr => toastr.error(errorMessage(xhr, 'Không thể tải dữ liệu Panorama.')));
            }

            // Ghép ảnh ẩn với ghim ở gần nó
            function linkThumbs() {
                const pins = hotspots.filter(h => !isExtra(h));

                hotspots.filter(isExtra).forEach(child => {
                    const pin = pins.find(p =>
                        Math.abs(normalizeYaw(p.yaw - child.yaw)) < 1 &&
                        Math.abs(p.pitch - child.pitch) < 8);

                    if (pin) child.parentId = pin.id;
                });
            }

            // Ghép Panorama từ các tile cube của 3DVista
            function createPanorama(panorama) {
                // Marzipano cần các mức từ nhỏ đến lớn
                const levels = [...panorama.frames[0].cube.levels].sort((a, b) => a.height - b.height);
                // Số thư mục của mỗi mức nằm ngay sau {face} trong url
                const folders = levels.map(l => decodeURIComponent(l.url).match(/\{face\}\/(\d+)\//)[1]);

                return {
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
                    }))
                };
            }

            function initViewer(panorama) {
                const initial = panorama.initialPosition || {};

                if (viewer) viewer.destroy();
                markers = {};

                viewer = new Marzipano.Viewer(viewerElement);
                scene = viewer.createScene({
                    ...createPanorama(panorama),
                    view: new Marzipano.RectilinearView({
                        ...toPosition(initial),
                        fov: toRad(initial.hfov || 100)
                    })
                });
                scene.switchTo();
                hotspots.forEach(createMarker);
                refreshVisibility();
            }

            /* ---------- Ghim trên ảnh ---------- */

            function createMarker(item) {
                const pin = pinOf(item);
                const anchor = pin || item; // ảnh hover neo theo ghim cha
                const usePerspective = Number(anchor.hfov) > 0;
                let $content;

                if (hasImage(item)) {
                    const {
                        width,
                        height
                    } = markerSize(item);
                    // Đẩy ảnh hover lên trên đỉnh ghim
                    const lift = pin ? (markerSize(pin).height + height) / 2 + GAP : 0;

                    $content = $('<img>', {
                        src: imageUrl(item),
                        draggable: false
                    }).css({
                        width,
                        height,
                        transform: usePerspective ?
                            `translateY(${-lift}px)` : `translate(-50%, calc(-50% - ${lift}px))`
                    });
                } else {
                    $content = $('<span>', {
                        class: 'hotspot-label',
                        text: item.label || item.tooltip || item.id
                    });
                }

                const element = $('<div>', {
                    class: 'hotspot-marker',
                    title: item.tooltip || item.label || item.id
                }).append($content)[0];

                markers[item.id] = scene.hotspotContainer().createHotspot(
                    element,
                    toPosition(anchor),
                    usePerspective ? {
                        perspective: {
                            radius: RADIUS
                        }
                    } : {}
                );

                // Ảnh hover không nhận chuột nên không cần gắn sự kiện
                if (isExtra(item)) {
                    element.style.pointerEvents = 'none';
                    return;
                }

                element.addEventListener('pointerenter', () => setHover(item.id));
                element.addEventListener('pointerleave', () => setHover(null));
                enableDrag(element, item.id);
            }

            function setHover(id) {
                hoverId = id;
                refreshVisibility();
            }

            function refreshVisibility() {
                const selected = findHotspot(selectedId);
                const list = childrenOf(hoverId || selected?.parentId || selected?.id);
                // Ưu tiên ảnh đang chọn, sau đó đến bản tiếng Việt
                const thumb = list.find(h => h.id === selectedId) ||
                    list.find(h => !/-en$/.test(h.label)) || list[0];

                hotspots.forEach(h => {
                    const show = isExtra(h) ? h === thumb || h.id === selectedId : !h.hidden;

                    $(markers[h.id]?.domElement()).children().css('visibility', show ? 'visible' : 'hidden');
                });
            }

            function enableDrag(element, id) {
                let dragging = false;
                const stop = () => {
                    dragging = false;
                    viewer.controls().enable();
                };

                element.addEventListener('pointerdown', e => {
                    e.preventDefault();
                    e.stopPropagation();
                    dragging = true;
                    viewer.controls().disable(); // không xoay ảnh khi đang kéo
                    element.setPointerCapture(e.pointerId);
                    selectHotspot(id);
                });

                element.addEventListener('pointermove', e => {
                    if (!dragging) return;

                    const rect = viewerElement.getBoundingClientRect();
                    const point = scene.view().screenToCoordinates({
                        x: e.clientX - rect.left,
                        y: e.clientY - rect.top
                    });
                    moveHotspot(id, toDeg(point.yaw), -toDeg(point.pitch));
                });

                element.addEventListener('pointerup', stop);
                element.addEventListener('pointercancel', stop);
            }

            function moveHotspot(id, yaw, pitch) {
                const item = findHotspot(id);
                const dYaw = yaw - item.yaw;
                const dPitch = pitch - item.pitch;

                [item, ...childrenOf(id)].forEach(h => {
                    h.yaw = +normalizeYaw(+h.yaw + dYaw).toFixed(6);
                    h.pitch = +(+h.pitch + dPitch).toFixed(6);
                    markers[h.id]?.setPosition(toPosition(pinOf(h) || h));
                });

                if (id === selectedId) fillCoordinates(item);
            }

            /* ---------- Danh sách và khung thông tin ---------- */

            function renderList() {
                const keyword = $('#hotspotSearch').val().toLowerCase();
                const items = hotspots.filter(h => nameOf(h).toLowerCase().includes(keyword));

                if (!items.length) {
                    $('#hotspotList').html('<p class="text-center text-muted py-4">Không có Hotspot.</p>');
                    return;
                }

                $('#hotspotList').empty().append(items.map((item, index) =>
                    $('<button>', {
                        type: 'button',
                        class: 'btn btn-block btn-sm text-left text-truncate ' +
                            (item.id === selectedId ? 'btn-primary' : 'btn-light'),
                        text: `${index + 1}. ${nameOf(item)}${item.hidden ? ' (đã ẩn)' : ''}`,
                        title: nameOf(item)
                    }).on('click', () => selectHotspot(item.id))
                ));
            }

            function fillCoordinates(item) {
                $('#hotspotYaw').val(item.yaw);
                $('#hotspotPitch').val(item.pitch);
            }

            function resetSelectionPanel() {
                $('#selectedName').text('Chưa chọn Hotspot');
                $('#thumbNote').text('Rê chuột vào ghim để xem ảnh thông tin.');
                $('#hotspotYaw, #hotspotPitch').val('');
                $('#hotspotYaw, #hotspotPitch, #btnApply, #btnToggle').prop('disabled', true);
                $('#btnToggle').text('Ẩn Hotspot');
            }

            function selectHotspot(id) {
                const item = findHotspot(id);
                const thumbs = childrenOf(id);
                const parent = item.parentId && findHotspot(item.parentId);
                let note = '';

                if (thumbs.length) note = 'Ảnh hiện khi rê chuột, sẽ di chuyển cùng ghim:';
                else if (parent) note = `Đây là ảnh hover của ghim "${parent.label || parent.id}".`;
                else if (isExtra(item)) note = 'Ảnh này đang ẩn mặc định.';

                selectedId = id;
                fillCoordinates(item);
                $('#selectedName').text(item.tooltip || item.label || item.id);
                $('#hotspotYaw, #hotspotPitch, #btnApply').prop('disabled', false);
                $('#btnToggle')
                    .prop('disabled', isExtra(item))
                    .text(item.hidden ? 'Hiện Hotspot' : 'Ẩn Hotspot');
                $('#thumbNote').text(note).append(thumbs.filter(hasImage).map(h =>
                    $('<img>', {
                        src: imageUrl(h),
                        title: h.label
                    }).css({
                        width: 90,
                        display: 'inline-block',
                        margin: 4
                    })
                ));

                renderList();
                refreshVisibility();
            }

            /* ---------- Audio ---------- */

            function setPlaying($button, playing) {
                $button
                    .toggleClass('btn-primary', playing)
                    .toggleClass('btn-outline-primary', !playing)
                    .html(playing ?
                        '<i class="fas fa-pause mr-1"></i> Tắt' :
                        '<i class="fas fa-play mr-1"></i> Bật');
            }

            function setupAudio(data) {
                ['Vn', 'En'].forEach(key => {
                    const audio = document.getElementById(`audio${key}`);
                    const $button = $(`#btnAudio${key}`);
                    const url = data?.[key.toLowerCase()];

                    audio.pause();
                    audio.removeAttribute('src');
                    if (url) audio.src = url;
                    audio.load();

                    setPlaying($button, false);
                    audio.onended = () => setPlaying($button, false);

                    $button.prop('disabled', !url).off('click').on('click', async () => {
                        if (!audio.paused) {
                            audio.pause();
                            audio.currentTime = 0;
                            setPlaying($button, false);
                            return;
                        }

                        try {
                            await audio.play();
                            setPlaying($button, true);
                        } catch (error) {
                            toastr.error('Không thể phát audio.');
                        }
                    });
                });

                $('#audioNote').text(data?.label_audio ? `Audio: ${data.label_audio}` : 'Audio mặc định đang tắt.');
            }

            /* ---------- Sự kiện ---------- */

            $('#hotspotSearch').on('input', renderList);

            $('#btnToggle').on('click', function() {
                const item = findHotspot(selectedId);
                item.hidden = !item.hidden;
                item.enabled = !item.hidden;
                selectHotspot(selectedId); // cập nhật ghim, nút và danh sách
            });

            $('#btnApply').on('click', function() {
                const yaw = parseFloat($('#hotspotYaw').val());
                const pitch = parseFloat($('#hotspotPitch').val());

                if (!Number.isFinite(yaw) || !Number.isFinite(pitch)) {
                    toastr.warning('Vui lòng nhập tọa độ hợp lệ.');
                    return;
                }

                moveHotspot(selectedId, yaw, pitch);
            });

            $('#btnSave').on('click', function() {
                const $button = $(this).prop('disabled', true);

                postJson(urls.save, {
                        panorama_id: panoramaId,
                        revision,
                        hotspots: hotspots.map(({
                            id,
                            yaw,
                            pitch,
                            enabled
                        }) => ({
                            id,
                            yaw,
                            pitch,
                            enabled
                        }))
                    })
                    .done(res => {
                        toastr.success(res.message);
                        loadData(); // loadData sẽ bật lại nút theo quyền
                    })
                    .fail(xhr => {
                        toastr.error(errorMessage(xhr, 'Không thể lưu dữ liệu.'));
                        $button.prop('disabled', false);
                    });
            });

            $('#btnReset').on('click', function() {
                if (!confirm('Khôi phục sẽ lấy lại hoàn toàn dữ liệu gốc ban đầu của tour. Bạn có chắc không?')) {
                    return;
                }

                postJson(urls.reset, {
                        panorama_id: panoramaId
                    })
                    .done(res => {
                        toastr.success(res.message);
                        loadData();
                    })
                    .fail(xhr => toastr.error(errorMessage(xhr, 'Không thể khôi phục dữ liệu.')));
            });

            loadData();
        });
    </script>
@endsection