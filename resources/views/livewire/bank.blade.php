<!-- View Index: /var/www/html/ke/resources/views/bank/index.blade.php -->
@extends('layouts.app2')
@section('main-content')
<div class="container mt-5">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">Daftar Bank</h3>
                    <div class="card-tools pull-right">
                        <button type="button" class="btn btn-primary btn-sm" id="create-bank">
                            <i class="fas fa-plus"></i> Tambah Bank
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <table class="table table-striped table-bordered" id="bank-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama Bank</th>                                
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="bankModal" tabindex="-1" role="dialog" aria-labelledby="bankModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bankModalLabel">Tambah Bank</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form id="bankForm">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="nama_bank">Nama Bank</label>
                        <input type="text" class="form-control" id="nama_bank" name="nama_bank" required>
                    </div>
                   
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
$(function () {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
        }
    });

    // Load datatable
    var table = $('#bank-table').DataTable({
        processing: true,
        serverSide: true,
        ajax: "{{ route('bank.datatable') }}",
        columns: [
            {data: 'DT_RowIndex', name: 'DT_RowIndex'},
            {data: 'nama_bank', name: 'nama_bank'},          
            {data: 'action', name: 'action', orderable: false, searchable: false}
        ]
    });

    // Create bank
    $('#create-bank').click(function () {
        $('#bankForm').trigger("reset");
        $('#bankModalLabel').html("Tambah Bank");
        $('#bankModal').modal('show');
        $('input[name="id_bank"]').remove();
    });

    // Store bank
    $('#bankForm').on('submit', function (e) {
        e.preventDefault();
        var formData = {
            nama_bank: $('#nama_bank').val(),
          
        }
        var state = $('#bankModalLabel').html();
        var type = "POST";
        var id_bank = $('input[name="id_bank"]').val();
        var url = "{{ route('bank.store') }}";

        if (state == "Edit Bank") {
            type = "POST";
            url = "/bank/" + id_bank;
            formData._method = 'PUT';
        }

        $.ajax({
            type: type,
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
            },
            url: url,
            data: formData,
            dataType: 'json',
            success: function (data) {
                $('#bankForm').trigger("reset");
                $('#bankModal').modal('hide');
                $('#bank-table').DataTable().ajax.reload();
                toastr.success(data.success);
            },
            error: function (data) {
                console.log('Error:', data);
                toastr.error('Error');
            }
        });
    });

    // Edit bank
    $('body').on('click', '.edit-bank', function () {
        var id_bank = $(this).data('id');
        $.get("/bank/" + id_bank + "/edit", function (data) {
            $('#nama_bank').val(data.nama_bank);
            $('#keterangan').val(data.keterangan);
            $('input[name="id_bank"]').remove();
            $('#bankForm').append('<input type="hidden" name="id_bank" value="' + data.id_bank + '">');
            $('#bankModalLabel').html("Edit Bank");
            $('#bankModal').modal('show');
        })
    });

    // Delete bank
    $('body').on('click', '.delete-bank', function () {
        if (confirm('Yakin ingin menghapus?')) {
            var id_bank = $(this).data("id");
            $.ajax({
                type: "DELETE",
                url: "/bank/" + id_bank,
                success: function (data) {
                    $('#bank-table').DataTable().ajax.reload();
                    toastr.success(data.success);
                },
                error: function (data) {
                    console.log('Error:', data);
                    toastr.error('Error');
                }
            });
        }
    });
});
</script>
@endpush