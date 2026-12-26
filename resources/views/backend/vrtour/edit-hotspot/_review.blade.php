<style>
    .diff-added { background: #e6ffed; color: #22863a; font-weight: bold; }
    .diff-removed { background: #ffeef0; color: #cb2431; text-decoration: line-through; }
</style>

<div class="card d-none" id="reviewBar">
    <div class="bg bg-secondary card-body py-2 d-flex flex-wrap justify-content-between align-items-center">
        <div id="reviewText"></div>
        <div class="ml-auto">
            <button type="button" class="btn btn-warning btn-sm" data-toggle="modal" data-target="#diffModal">Xem thay đổi</button>
            <button type="button" class="btn btn-success btn-sm" id="btnApprove">Duyệt</button>
            <button type="button" class="btn btn-danger btn-sm" id="btnDeny">Từ chối</button>
        </div>
    </div>
</div>

<div class="modal fade" id="diffModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">So sánh thay đổi (Bản gốc vs Bản nháp)</h5>
                <button type="button" class="close" data-dismiss="modal">&times;</button>
            </div>
            <div class="modal-body" id="diffBody"></div>
        </div>
    </div>
</div>

<script>
    window.HotspotReview = (function () {
        let ghost = null;

        const value = (key, v) => key === 'enabled' ? (v ? 'Hiện' : 'Ẩn') : v;

        // Đóng popup, đánh dấu vị trí cũ và quay tới vị trí mới
        function locate(change, ctx) {
            $('#diffModal').modal('hide');
            if (ghost) ctx.scene.hotspotContainer().destroyHotspot(ghost);

            const dot = $('<div>').text('Cũ').css({
                width: 36, height: 36, lineHeight: '30px', textAlign: 'center', background: '#fff',
                border: '3px solid red', borderRadius: '50%', transform: 'translate(-50%, -50%)',
                pointerEvents: 'none'
            });
            ghost = ctx.scene.hotspotContainer()
                .createHotspot($('<div>').append(dot)[0], ctx.toPosition(change.old));

            ctx.select(change.id);
            ctx.scene.lookTo(ctx.toPosition(change.new));
            ctx.el.scrollIntoView({ behavior: 'smooth' });
        }

        function column(change, side, ctx) {
            const isNew = side === 'new';
            const $col = $('<div class="col-6 p-3">').addClass(isNew ? '' : 'bg-light border-right')
                .append($('<div class="border-bottom pb-1 mb-2 font-weight-bold">')
                    .addClass(isNew ? 'text-primary' : 'text-muted')
                    .text(isNew ? 'Bản nháp (Đang sửa)' : 'Bản gốc'));

            [['yaw', 'Yaw'], ['pitch', 'Pitch'], ['enabled', 'Hiển thị']]
                .filter(([key]) => change.old[key] !== change.new[key])
                .forEach(([key, label]) => $col.append($('<div>').append(
                    document.createTextNode(label + ': '),
                    $('<span>').addClass(isNew ? 'diff-added' : 'diff-removed')
                        .text(value(key, change[side][key]))
                )));
            return $col;
        }

        function send(ctx, data) {
            $.ajax({ url: ctx.url, type: 'POST', headers: ctx.headers, data: data })
                .done(res => { toastr.success(res.message); ctx.reload(); })
                .fail(xhr => toastr.error(xhr.responseJSON?.message || 'Không thể xử lý.'));
        }

        function render(res, ctx) {
            const ticket = res.ticket;
            ghost = null;
            $('#reviewBar').toggleClass('d-none', !ticket);
            if (!ticket) return;

            const status = ticket.status === 'rejected'
                ? 'Bị từ chối: ' + ticket.reason
                : 'Đang chờ duyệt cấp ' + (ticket.level + 1) + ' (tổng 2 cấp)';

            $('#reviewText').text(`${status}. ${ticket.changes.length} hotspot thay đổi, người sửa: ${ticket.user}.`);
            $('#btnApprove').toggle(res.canReview);
            $('#btnDeny').toggle(res.canReject);

            $('#diffBody').empty().append(
                $('<div class="alert alert-warning">').append(
                    [['Người sửa', ticket.user], ['Cập nhật lần cuối', ticket.updated_at], ['Cấp duyệt', status]]
                        .map(([k, v]) => $('<div>').append($('<strong>').text(k + ': '), document.createTextNode(v)))
                ),
                ticket.changes.map(change => {
                    const item = ctx.find(change.id);
                    return $('<div class="card">').append(
                        $('<div class="card-header py-2 d-flex justify-content-between">').append(
                            $('<strong>').text(item.tooltip || item.label),
                            $('<button type="button" class="btn btn-info btn-sm ml-auto">Xem trên ảnh</button>')
                                .on('click', () => locate(change, ctx))
                        ),
                        $('<div class="row no-gutters">')
                            .append(column(change, 'old', ctx), column(change, 'new', ctx))
                    );
                })
            );

            $('#btnApprove').off('click').on('click',
                () => send(ctx, { action: 'approve', revision: res.revision }));
            $('#btnDeny').off('click').on('click', () => {
                const reason = (prompt('Lý do từ chối:') || '').trim();
                if (reason) send(ctx, { action: 'reject', reason: reason, revision: res.revision });
            });
        }

        return { render };
    })();
</script>