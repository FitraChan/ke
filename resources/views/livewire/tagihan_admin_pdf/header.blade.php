<header class="header">
  <img src="{{ asset('images/logo-mbc_2.png') }}" alt="logo" class="logo">
  <div>
    <h1>REKAP KEWAJIBAN MAHASISWA</h1>
    <div class="muted">Rekap otomatis — {{ date('d M Y') }}</div>
  </div>
</header>

<section class="meta">
  <div class="info-vertical">
       <div><span class="label">Reguler</span>: {{ $reg ?? '-' }}</div>

       <div><span class="label">Luar Negeri</span>: {{ $ln ?? '-' }}</div>

      <div><span class="label">Total</span>: {{ $all ?? '-' }}</div>



  </div>
</section>
