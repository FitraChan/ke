<table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr class="text-center">
                <th style="width:50%">Status Mahasiswa Tahun Ajaran <?= $tahun_ajaran; ?></th>
                <th style="width:50%">Jumlah Mahasiswa</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Aktif</td>
                <td class="text-center">{{ $total_aktif }}</td>
            </tr>
             <tr>
                <td>Cuti</td>
                <td class="text-center">{{ $total_cuti }}</td>
            </tr>
            <tr>
                <td>Tidak Aktif</td>
                <td class="text-center">{{ $total_tidak_aktif }}</td>
            </tr>
            
              <tr>
                <td>Do</td>
                <td class="text-center">{{ $do }}</td>
            </tr>


           <tr>          
                <td>Alumni</td>
                <td class="text-center">{{ $total_lulus }}</td>
            </tr>
            
        </tbody>
    </table>
</div>
