<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bukti reservasi {{ $kodeBooking }} | DilzzHotel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <style>
        body { background: #f5f5f5; color: #222; }
        .receipt { max-width: 760px; margin: 48px auto; padding: 38px; border: 1px solid #e8e8e8; border-radius: 16px; background: #fff; }
        .receipt-label { color: #717171; font-size: .85rem; }
        .receipt-value { font-weight: 600; }
        @media print {
            body { background: #fff; }
            .receipt { max-width: none; margin: 0; padding: 0; border: 0; }
            .receipt-actions { display: none !important; }
        }
    </style>
</head>
<body>
<main class="receipt">
    <header class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 pb-3 border-bottom">
        <div>
            <span class="receipt-label text-uppercase">Bukti reservasi</span>
            <h1 class="h3 mt-1 mb-0">DilzzHotel</h1>
        </div>
        <strong class="fs-5">{{ $kodeBooking }}</strong>
    </header>

    <div class="row g-3">
        <div class="col-sm-6"><div class="receipt-label">Nama pemesan</div><div class="receipt-value">{{ $booking->user->name }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Nama hotel</div><div class="receipt-value">{{ $booking->kamar->hotel->nama_hotel }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Kota</div><div class="receipt-value">{{ $booking->kamar->hotel->kota }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Kamar</div><div class="receipt-value">{{ $booking->kamar->nama_kamar }} · {{ $booking->kamar->tipe_kamar }} · nomor {{ $booking->unitKamar->nomor_kamar ?? '-' }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Check-in</div><div class="receipt-value">{{ $booking->check_in }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Check-out</div><div class="receipt-value">{{ $booking->check_out }}</div></div>
        <div class="col-sm-6"><div class="receipt-label">Total malam</div><div class="receipt-value">{{ $booking->total_malam }} malam</div></div>
        <div class="col-sm-6"><div class="receipt-label">Total harga</div><div class="receipt-value">Rp{{ number_format($booking->total_harga, 0, ',', '.') }}</div></div>
        <div class="col-12"><div class="receipt-label">Catatan admin</div><div class="receipt-value">{{ $booking->catatan_admin ?: '-' }}</div></div>
    </div>

    <div class="receipt-actions d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
        <button type="button" class="btn btn-dark" onclick="window.print()"><i class="fa-solid fa-print"></i> Cetak / Simpan PDF</button>
        <a href="{{ route('home') }}" class="btn btn-outline-secondary">Kembali</a>
    </div>
</main>
</body>
</html>
