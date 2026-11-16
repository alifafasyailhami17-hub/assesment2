@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div><h2 class="mb-1">{{ Auth::user()->isStaff() ? 'Pengelolaan Pengaduan' : 'Pengaduan Saya' }}</h2><p class="text-secondary mb-0">Cari laporan, pantau status, dan tindak lanjuti kerusakan fasilitas.</p></div>
</div>
<div id="ajax-alert" aria-live="polite"></div>

<div class="row g-3 mb-3">
    @if (Auth::user()->role === 'mahasiswa')
    <div class="col-lg-4">
        <div class="card h-100"><div class="card-body">
            <h5 class="card-title">Buat Pengaduan</h5>
            <form id="form-pengaduan" action="{{ route('pengaduan.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-3"><label for="fasilitas_id" class="form-label">Fasilitas</label>
                    <select id="fasilitas_id" name="fasilitas_id" class="form-select" required><option value="">Pilih fasilitas</option>
                        @foreach ($fasilitas as $facility)<option value="{{ $facility->id }}">{{ $facility->nama }} ({{ $facility->lokasi }})</option>@endforeach
                    </select><div class="invalid-feedback" data-error="fasilitas_id"></div>
                </div>
                <div class="mb-3"><label for="deskripsi" class="form-label">Deskripsi Kerusakan</label><textarea id="deskripsi" name="deskripsi" rows="4" minlength="10" class="form-control" required></textarea><div class="invalid-feedback" data-error="deskripsi"></div></div>
                <div class="mb-3"><label for="foto" class="form-label">Foto (opsional, maks. 5 MB)</label><input id="foto" type="file" name="foto" accept="image/*" class="form-control"><div class="invalid-feedback" data-error="foto"></div></div>
                <button type="submit" class="btn btn-primary w-100"><span class="button-label">Kirim Pengaduan</span></button>
            </form>
        </div></div>
    </div>
    @endif

    <div class="col-lg-{{ Auth::user()->role === 'mahasiswa' ? 8 : 12 }}">
        <form method="GET" action="{{ route('pengaduan.index') }}" class="card card-body mb-3">
            <div class="row g-2"><div class="col-md"><label class="visually-hidden" for="q">Cari laporan</label><input id="q" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari deskripsi, fasilitas, atau pelapor"></div>
                @if (Auth::user()->isStaff())<div class="col-md-3"><label class="visually-hidden" for="filter-status">Filter status</label><select id="filter-status" name="status" class="form-select"><option value="">Semua status</option>@foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div>@endif
                <div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div>
            </div>
        </form>
        <div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
            <thead><tr><th>Tanggal</th><th>Pelapor</th><th>Fasilitas</th><th>Deskripsi</th><th>Foto</th><th>Status</th>@if (Auth::user()->isStaff() || Auth::user()->role === 'mahasiswa')<th>Aksi</th>@endif</tr></thead>
            <tbody id="tabel-pengaduan">
            @forelse ($pengaduan as $report)
                @php $canEdit = Auth::user()->role === 'mahasiswa' && $report->user_id === Auth::id() && $report->status === 'baru'; @endphp
                <tr id="pengaduan-{{ $report->id }}" data-id="{{ $report->id }}">
                    <td class="report-date text-nowrap">{{ $report->created_at->format('d/m/Y H:i') }}</td><td class="report-user">{{ $report->user->name }}</td><td class="report-facility">{{ $report->fasilitas->nama }}</td><td class="report-description">{{ $report->deskripsi }}</td>
                    <td class="report-photo">@if ($report->foto_url)<a href="{{ $report->foto_url }}" target="_blank" rel="noopener"><img src="{{ $report->foto_url }}" alt="Foto laporan fasilitas" class="report-thumbnail"></a>@else<span class="text-secondary">-</span>@endif</td>
                    <td class="report-status">
                        @if (Auth::user()->isStaff())
                            <form action="{{ route('pengaduan.status', $report) }}" method="POST" class="status-form d-flex gap-2">@csrf @method('PATCH')<select name="status" class="form-select form-select-sm" aria-label="Status pengaduan">@foreach (['baru' => 'Baru', 'diproses' => 'Diproses', 'selesai' => 'Selesai'] as $value => $label)<option value="{{ $value }}" @selected($report->status === $value)>{{ $label }}</option>@endforeach</select><button class="btn btn-sm btn-outline-primary">Simpan</button></form>
                        @else<span class="badge text-bg-{{ ['baru' => 'secondary', 'diproses' => 'warning', 'selesai' => 'success'][$report->status] ?? 'secondary' }}">{{ ucfirst($report->status) }}</span>@endif
                    </td>
                    @if (Auth::user()->isStaff() || Auth::user()->role === 'mahasiswa')<td class="text-nowrap">
                        @if ($canEdit)<button type="button" class="btn btn-sm btn-outline-primary edit-report" data-url="{{ route('pengaduan.update', $report) }}" data-fasilitas="{{ $report->fasilitas_id }}" data-deskripsi="{{ $report->deskripsi }}">Ubah</button>@endif
                        @if (Auth::user()->isStaff() || $canEdit)<form action="{{ route('pengaduan.destroy', $report) }}" method="POST" class="delete-report d-inline">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus</button></form>@endif
                    </td>@endif
                </tr>
            @empty
                <tr id="baris-kosong"><td colspan="7" class="text-center text-secondary py-4">Belum ada pengaduan yang cocok.</td></tr>
            @endforelse
            </tbody>
        </table></div></div>
        <div class="mt-3">{{ $pengaduan->links('pagination::bootstrap-5') }}</div>
    </div>
</div>

@if (Auth::user()->role === 'mahasiswa')
<div class="modal fade" id="editReportModal" tabindex="-1" aria-labelledby="editReportTitle" aria-hidden="true"><div class="modal-dialog"><div class="modal-content">
    <form id="form-edit-pengaduan" method="POST" enctype="multipart/form-data"><div class="modal-header"><h5 class="modal-title" id="editReportTitle">Ubah Pengaduan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body">@csrf @method('PUT')
            <div class="mb-3"><label for="edit-fasilitas" class="form-label">Fasilitas</label><select id="edit-fasilitas" name="fasilitas_id" class="form-select" required>@foreach ($fasilitas as $facility)<option value="{{ $facility->id }}">{{ $facility->nama }} ({{ $facility->lokasi }})</option>@endforeach</select><div class="invalid-feedback" data-error="fasilitas_id"></div></div>
            <div class="mb-3"><label for="edit-deskripsi" class="form-label">Deskripsi</label><textarea id="edit-deskripsi" name="deskripsi" rows="4" minlength="10" class="form-control" required></textarea><div class="invalid-feedback" data-error="deskripsi"></div></div>
            <div class="mb-3"><label for="edit-foto" class="form-label">Ganti foto (opsional)</label><input id="edit-foto" type="file" name="foto" accept="image/*" class="form-control"><div class="invalid-feedback" data-error="foto"></div></div>
        </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary"><span class="button-label">Simpan Perubahan</span></button></div>
    </form>
</div></div></div>
@endif
@endsection

@push('scripts')
<script>
$(function () {
    const csrf = $('meta[name="csrf-token"]').attr('content');
    const alertBox = $('#ajax-alert');

    function showMessage(message, type = 'success') {
        alertBox.html($('<div>').addClass('alert alert-' + type + ' alert-dismissible fade show').text(message)
            .append($('<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup">')));
    }

    function statusBadge(status) {
        const colors = {baru: 'secondary', diproses: 'warning', selesai: 'success'};
        return $('<span>').addClass('badge text-bg-' + (colors[status] || 'secondary')).text(status.charAt(0).toUpperCase() + status.slice(1));
    }

    function makeRow(data) {
        const row = $('<tr>').attr({id: 'pengaduan-' + data.id, 'data-id': data.id});
        row.append($('<td>').addClass('report-date text-nowrap').text(data.tanggal));
        row.append($('<td>').addClass('report-user').text(data.user));
        row.append($('<td>').addClass('report-facility').text(data.fasilitas));
        row.append($('<td>').addClass('report-description').text(data.deskripsi));
        const photo = $('<td>').addClass('report-photo');
        if (data.foto_url) photo.append($('<a>').attr({href: data.foto_url, target: '_blank', rel: 'noopener'}).append($('<img>').attr({src: data.foto_url, alt: 'Foto laporan fasilitas'}).addClass('report-thumbnail')));
        else photo.append($('<span>').addClass('text-secondary').text('-'));
        row.append(photo).append($('<td>').addClass('report-status').append(statusBadge(data.status)));
        const actions = $('<td>').addClass('text-nowrap');
        @if (Auth::user()->role === 'mahasiswa')
        actions.append($('<button type="button" class="btn btn-sm btn-outline-primary edit-report">').text('Ubah').attr({'data-url': '{{ url('/pengaduan') }}/' + data.id, 'data-fasilitas': data.fasilitas_id, 'data-deskripsi': data.deskripsi}));
        @endif
        actions.append($('<button type="button" class="btn btn-sm btn-outline-danger delete-report-ajax">').text('Hapus').attr('data-url', '{{ url('/pengaduan') }}/' + data.id));
        row.append(actions);
        return row;
    }

    function submitAjax(form, success) {
        const $form = $(form);
        $form.find('.is-invalid').removeClass('is-invalid');
        $form.find('.invalid-feedback').text('');
        const button = $form.find('button[type="submit"], button:not([type])').first();
        button.prop('disabled', true).find('.button-label').text('Menyimpan...');
        $.ajax({url: $form.attr('action'), method: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json', headers: {'X-CSRF-TOKEN': csrf}})
            .done(success)
            .fail(function (xhr) {
                if (xhr.status === 422 && xhr.responseJSON?.errors) {
                    $.each(xhr.responseJSON.errors, function (field, messages) {
                        $form.find('[name="' + field + '"]').addClass('is-invalid');
                        $form.find('[data-error="' + field + '"]').text(messages[0]);
                    });
                } else showMessage(xhr.responseJSON?.message || 'Permintaan gagal. Silakan coba lagi.', 'danger');
            })
            .always(function () { button.prop('disabled', false).find('.button-label').text(button.data('idle-label')); });
    }

    $('button .button-label').each(function () { $(this).closest('button').data('idle-label', $(this).text()); });
    $('#form-pengaduan').on('submit', function (event) {
        event.preventDefault();
        submitAjax(this, function (response) {
            $('#baris-kosong').remove();
            $('#tabel-pengaduan').prepend(makeRow(response.data));
            event.target.reset();
            showMessage(response.message);
        });
    });

    $(document).on('click', '.edit-report', function () {
        const button = $(this);
        const form = $('#form-edit-pengaduan').attr('action', button.attr('data-url'))[0];
        $('#edit-fasilitas').val(button.attr('data-fasilitas'));
        $('#edit-deskripsi').val(button.attr('data-deskripsi'));
        $('#edit-foto').val('');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editReportModal')).show();
    });
    $('#form-edit-pengaduan').on('submit', function (event) {
        event.preventDefault();
        submitAjax(this, function (response) {
            const row = makeRow(response.data);
            $('#pengaduan-' + response.data.id).replaceWith(row);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('editReportModal')).hide();
            showMessage(response.message);
        });
    });

    $(document).on('submit', '.status-form', function (event) {
        event.preventDefault();
        const form = this;
        $.ajax({url: $(form).attr('action'), method: 'POST', data: $(form).serialize(), dataType: 'json', headers: {'X-CSRF-TOKEN': csrf}})
            .done(function (response) {
                const statusCell = $(form).closest('.report-status');
                statusCell.empty().append(form).find('select').val(response.status);
                showMessage(response.message);
            })
            .fail(function (xhr) { showMessage(xhr.responseJSON?.message || 'Status gagal diperbarui.', 'danger'); });
    });

    $(document).on('submit', '.delete-report', function (event) {
        event.preventDefault();
        if (!window.confirm('Hapus pengaduan ini? Tindakan ini tidak dapat dibatalkan.')) return;
        const form = this;
        $.ajax({url: $(form).attr('action'), method: 'POST', data: new FormData(form), processData: false, contentType: false, dataType: 'json', headers: {'X-CSRF-TOKEN': csrf}})
            .done(function (response) { $('#pengaduan-' + $(form).closest('tr').data('id')).remove(); showMessage(response.message); })
            .fail(function (xhr) { showMessage(xhr.responseJSON?.message || 'Pengaduan gagal dihapus.', 'danger'); });
    });

    $(document).on('click', '.delete-report-ajax', function () {
        const button = $(this);
        if (!window.confirm('Hapus pengaduan ini? Tindakan ini tidak dapat dibatalkan.')) return;
        $.ajax({url: button.attr('data-url'), method: 'DELETE', dataType: 'json', headers: {'X-CSRF-TOKEN': csrf}})
            .done(function (response) { button.closest('tr').remove(); showMessage(response.message); })
            .fail(function (xhr) { showMessage(xhr.responseJSON?.message || 'Pengaduan gagal dihapus.', 'danger'); });
    });
});
</script>
@endpush
