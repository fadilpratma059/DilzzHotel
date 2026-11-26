<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Kamar;
use App\Models\UnitKamar;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class HotelController extends Controller
{
    private const STATUS_BOOKING_AKTIF = ['pending', 'dikonfirmasi'];

    private const DAFTAR_TIPE_KAMAR = [
        'standar' => 'Standar',
        'superior' => 'Superior',
        'deluxe' => 'Deluxe',
        'twin' => 'Twin',
        'double' => 'Double',
        'family' => 'Family',
        'junior suite' => 'Junior Suite',
        'suite' => 'Suite',
        'executive suite' => 'Executive Suite',
        'presidential suite' => 'Presidential Suite',
    ];

    private function uploadGambar(?UploadedFile $file, string $folderRelatif): ?string
    {
        if (! $file) {
            return null;
        }

        $folder = public_path($folderRelatif);

        if (! is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $namaFile = now()->format('YmdHis').'_'.uniqid().'.'.$file->extension();
        $file->move($folder, $namaFile);

        return $namaFile;
    }

    private function hapusGambar(?string $namaFile, string $folderRelatif): void
    {
        if ($namaFile && is_file(public_path($folderRelatif.'/'.$namaFile))) {
            unlink(public_path($folderRelatif.'/'.$namaFile));
        }
    }

    private function buatNomorKamarOtomatis(Kamar $kamar, int $jumlahKamar): void
    {
        $jumlahUnit = $kamar->unitKamar()->count();

        if ($jumlahUnit >= $jumlahKamar) {
            return;
        }

        $nomorTerpakai = array_fill_keys(
            UnitKamar::query()->where('hotel_id', $kamar->hotel_id)->pluck('nomor_kamar')->all(),
            true,
        );
        $nomorKamar = 1001;

        foreach (array_keys($nomorTerpakai) as $nomorTerdaftar) {
            if (ctype_digit((string) $nomorTerdaftar)) {
                $nomorKamar = max($nomorKamar, (int) $nomorTerdaftar + 1);
            }
        }

        while ($jumlahUnit < $jumlahKamar) {
            $nomor = (string) $nomorKamar;

            if (! isset($nomorTerpakai[$nomor])) {
                $kamar->unitKamar()->create([
                    'hotel_id' => $kamar->hotel_id,
                    'nomor_kamar' => $nomor,
                ]);
                $nomorTerpakai[$nomor] = true;
                $jumlahUnit++;
            }

            $nomorKamar++;
        }
    }

    private function pastikanNomorUnitTersediaDiHotel(Kamar $kamar, int $hotelId): void
    {
        if ($kamar->hotel_id === $hotelId) {
            return;
        }

        $nomorKamar = $kamar->unitKamar()->pluck('nomor_kamar');

        if (UnitKamar::query()
            ->where('hotel_id', $hotelId)
            ->where('kamar_id', '!=', $kamar->id)
            ->whereIn('nomor_kamar', $nomorKamar->all())
            ->exists()) {
            throw ValidationException::withMessages([
                'hotel_id' => 'Hotel tujuan sudah menggunakan salah satu nomor kamar ini.',
            ]);
        }
    }

    private function tautanWhatsapp(Hotel $hotel): ?string
    {
        $nomorWhatsapp = preg_replace('/\D+/', '', $hotel->nomor_whatsapp ?? '');

        if (! $nomorWhatsapp) {
            return null;
        }

        if (str_starts_with($nomorWhatsapp, '0')) {
            $nomorWhatsapp = '62'.substr($nomorWhatsapp, 1);
        } elseif (! str_starts_with($nomorWhatsapp, '62')) {
            $nomorWhatsapp = '62'.$nomorWhatsapp;
        }

        $pesan = rawurlencode('Halo, saya ingin bertanya mengenai hotel '.$hotel->nama_hotel.'.');

        return 'https://wa.me/'.$nomorWhatsapp.'?text='.$pesan;
    }

    private function maximumBookingOverlap(Kamar $kamar): int
    {
        /** @var list<array{0: string, 1: int}> $events */
        $events = [];

        foreach ($kamar->booking()->whereIn('status', self::STATUS_BOOKING_AKTIF)->get(['check_in', 'check_out']) as $booking) {
            $events[] = [$booking->check_in, 1];
            $events[] = [$booking->check_out, -1];
        }

        usort($events, fn (array $first, array $second): int => strcmp($first[0], $second[0]) ?: ($first[1] <=> $second[1]));

        $activeBookings = 0;
        $maximumBookings = 0;

        foreach ($events as [, $change]) {
            $activeBookings += $change;
            $maximumBookings = max($maximumBookings, $activeBookings);
        }

        return $maximumBookings;
    }

    public function home(): View|RedirectResponse
    {
        $hotel = Hotel::query()->orderBy('id')->first();

        if ($hotel) {
            return redirect()->route('hotel.show', $hotel);
        }

        return view('hotel.home');
    }

    public function showHotel(Request $request, Hotel $hotel): View
    {
        Booking::checkoutExpired();

        $tanggal = $request->validate([
            'check_in' => ['nullable', 'required_with:check_out', 'date', 'after_or_equal:today'],
            'check_out' => ['nullable', 'required_with:check_in', 'date', 'after:check_in'],
            'tipe_kamar' => ['nullable', 'string', 'max:100'],
            'urut_harga' => ['nullable', 'in:termurah,termahal'],
        ]);

        $adaTanggal = ! empty($tanggal['check_in']) && ! empty($tanggal['check_out']);
        $tipeKamarTersedia = $hotel->kamar()
            ->select('tipe_kamar')
            ->distinct()
            ->orderBy('tipe_kamar')
            ->pluck('tipe_kamar');

        $hotel->load(['kamar' => function (HasMany $query) use ($adaTanggal, $tanggal): void {
            if (! empty($tanggal['tipe_kamar'])) {
                $query->where('tipe_kamar', $tanggal['tipe_kamar']);
            }

            if (($tanggal['urut_harga'] ?? null) === 'termurah') {
                $query->orderBy('harga_per_malam');
            } elseif (($tanggal['urut_harga'] ?? null) === 'termahal') {
                $query->orderByDesc('harga_per_malam');
            }

            if ($adaTanggal) {
                $query->withCount(['booking as jumlah_booking_aktif' => function (Builder $bookingQuery) use ($tanggal): void {
                    $bookingQuery->whereIn('status', self::STATUS_BOOKING_AKTIF)
                        ->where('check_in', '<', $tanggal['check_out'])
                        ->where('check_out', '>', $tanggal['check_in']);
                }]);
            }

            $query->with(['unitKamar' => function (HasMany $unitQuery) use ($adaTanggal, $tanggal): void {
                if ($adaTanggal) {
                    $unitQuery->whereDoesntHave('booking', function (Builder $bookingQuery) use ($tanggal): void {
                        $bookingQuery
                            ->whereIn('status', self::STATUS_BOOKING_AKTIF)
                            ->where('check_in', '<', $tanggal['check_out'])
                            ->where('check_out', '>', $tanggal['check_in']);
                    });
                }

                $unitQuery->orderBy('nomor_kamar');
            }]);
        }]);

        foreach ($hotel->kamar as $kamar) {
            $jumlahStokTersedia = max(0, $kamar->jumlah_kamar - ($adaTanggal ? $kamar->jumlah_booking_aktif : 0));
            $kamar->setAttribute(
                'available_rooms',
                min($kamar->unitKamar->count(), $jumlahStokTersedia),
            );
        }

        $tautanWhatsapp = $this->tautanWhatsapp($hotel);
        $riwayatBooking = $request->user() && $request->user()->role !== 'admin'
            ? Booking::with(['kamar.hotel', 'unitKamar'])->where('user_id', $request->user()->id)->latest()->get()
            : collect();

        return view('hotel.show', compact(
            'hotel',
            'tanggal',
            'adaTanggal',
            'tipeKamarTersedia',
            'tautanWhatsapp',
            'riwayatBooking',
        ));
    }

    public function storeBooking(Request $request, Kamar $kamar): RedirectResponse
    {
        abort_if($request->user()->role === 'admin', 403);

        Booking::checkoutExpired();

        $validated = $request->validate([
            'check_in' => ['required', 'date', 'after_or_equal:today'],
            'check_out' => ['required', 'date', 'after:check_in'],
        ]);

        DB::transaction(function () use ($validated, $kamar, $request): void {
            $kamar = Kamar::query()->lockForUpdate()->findOrFail($kamar->id);

            if ($kamar->jumlah_kamar <= 0) {
                throw ValidationException::withMessages([
                    'check_in' => 'Kamar sudah penuh dan tidak tersedia untuk dipesan.',
                ]);
            }

            $jumlahTerpesan = $kamar->booking()
                ->whereIn('status', self::STATUS_BOOKING_AKTIF)
                ->where('check_in', '<', $validated['check_out'])
                ->where('check_out', '>', $validated['check_in'])
                ->count();

            if ($jumlahTerpesan >= $kamar->jumlah_kamar) {
                throw ValidationException::withMessages([
                    'check_in' => 'Kamar sudah penuh pada tanggal yang dipilih. Silakan pilih tanggal lain.',
                ]);
            }

            $malam = (int) Carbon::parse($validated['check_in'])->diffInDays(Carbon::parse($validated['check_out']));

            Booking::create([
                'user_id' => $request->user()->id,
                'kamar_id' => $kamar->id,
                'check_in' => $validated['check_in'],
                'check_out' => $validated['check_out'],
                'total_malam' => $malam,
                'total_harga' => $malam * $kamar->harga_per_malam,
                'status' => 'pending',
            ]);
        });

        return redirect()->route('home')->with('success', 'Booking terkirim! Menunggu admin menentukan nomor kamar dan mengonfirmasi.');
    }

    public function adminDashboard(): View
    {
        Booking::checkoutExpired();

        $pendingCount = Booking::where('status', 'pending')->count();
        $totalHotel = Hotel::count();
        $totalKamar = Kamar::sum('jumlah_kamar');
        $estimasiPendapatan = Booking::whereIn('status', ['dikonfirmasi', 'checkout'])->sum('total_harga');

        return view('admin.dashboard', compact(
            'pendingCount',
            'totalHotel',
            'totalKamar',
            'estimasiPendapatan',
        ));
    }

    public function adminBooking(): View
    {
        Booking::checkoutExpired();

        $daftarBooking = Booking::with(['user', 'kamar.hotel', 'kamar.unitKamar', 'unitKamar'])->latest()->get();
        $pendingCount = Booking::where('status', 'pending')->count();

        return view('admin.booking', compact('daftarBooking', 'pendingCount'));
    }

    public function adminHotel(): View
    {
        $daftarHotel = Hotel::query()
            ->withCount('kamar')
            ->orderBy('id')
            ->limit(1)
            ->get();

        return view('admin.hotel', compact('daftarHotel'));
    }

    public function adminKamar(): View
    {
        $daftarHotel = Hotel::query()->orderBy('nama_hotel')->get();
        $daftarKamar = Kamar::with(['hotel', 'unitKamar'])->withCount('booking')->latest()->get();
        $daftarTipeKamar = self::DAFTAR_TIPE_KAMAR;

        return view('admin.kamar', compact('daftarHotel', 'daftarKamar', 'daftarTipeKamar'));
    }

    public function storeHotel(Request $request): RedirectResponse
    {
        if (Hotel::query()->exists()) {
            throw ValidationException::withMessages([
                'nama_hotel' => 'Aplikasi ini hanya mendukung satu hotel. Silakan edit profil hotel yang sudah ada.',
            ]);
        }

        $validated = $request->validate([
            'nama_hotel' => ['required', 'string', 'max:255'],
            'kota' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'nomor_whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\-\s]+$/'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $validated['gambar'] = $this->uploadGambar($request->file('gambar'), 'images/hotel');
        Hotel::create($validated);

        return redirect()->route('admin.hotel.index')->with('success', 'Hotel berhasil ditambahkan.');
    }

    public function editHotel(Hotel $hotel): View
    {
        return view('admin.edit_hotel', compact('hotel'));
    }

    public function updateHotel(Request $request, Hotel $hotel): RedirectResponse
    {
        $validated = $request->validate([
            'nama_hotel' => ['required', 'string', 'max:255'],
            'kota' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'deskripsi' => ['nullable', 'string'],
            'nomor_whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+().\-\s]+$/'],
            'instagram_url' => ['nullable', 'url:http,https', 'max:255'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $gambarLama = $hotel->gambar;

        if ($request->hasFile('gambar')) {
            $validated['gambar'] = $this->uploadGambar($request->file('gambar'), 'images/hotel');
        } else {
            unset($validated['gambar']);
        }

        $hotel->update($validated);

        if ($request->hasFile('gambar')) {
            $this->hapusGambar($gambarLama, 'images/hotel');
        }

        return redirect()->route('admin.hotel.index')->with('success', 'Informasi hotel berhasil diperbarui.');
    }

    public function storeKamar(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'hotel_id' => ['required', 'exists:hotel,id'],
            'nama_kamar' => ['required', 'string', 'max:255'],
            'tipe_kamar' => ['required', 'string', 'max:100'],
            'harga_per_malam' => ['required', 'integer', 'min:1'],
            'jumlah_kamar' => ['required', 'integer', 'min:1'],
            'fasilitas' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            Hotel::query()->lockForUpdate()->findOrFail($validated['hotel_id']);
            $validated['gambar'] = $this->uploadGambar($request->file('gambar'), 'images/kamar');
            $kamar = Kamar::create($validated);

            $this->buatNomorKamarOtomatis($kamar, (int) $kamar->jumlah_kamar);
        });

        return redirect()->route('admin.kamar.index')->with('success', 'Kamar berhasil ditambahkan.');
    }

    public function editKamar(Kamar $kamar): View
    {
        $daftarHotel = Hotel::query()->orderBy('nama_hotel')->get();
        $daftarTipeKamar = self::DAFTAR_TIPE_KAMAR;
        $kamar->load('unitKamar');

        return view('admin.edit_kamar', compact('kamar', 'daftarHotel', 'daftarTipeKamar'));
    }

    public function updateKamar(Request $request, Kamar $kamar): RedirectResponse
    {
        $validated = $request->validate([
            'hotel_id' => ['required', 'exists:hotel,id'],
            'nama_kamar' => ['required', 'string', 'max:255'],
            'tipe_kamar' => ['required', 'string', 'max:100'],
            'harga_per_malam' => ['required', 'integer', 'min:1'],
            'jumlah_kamar' => ['required', 'integer', 'min:1'],
            'fasilitas' => ['nullable', 'string'],
            'gambar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $gambarLama = $kamar->gambar;

        DB::transaction(function () use ($kamar, $request, $validated): void {
            $kamar = Kamar::query()->lockForUpdate()->findOrFail($kamar->id);
            Hotel::query()->lockForUpdate()->findOrFail($validated['hotel_id']);

            if ($this->maximumBookingOverlap($kamar) > $validated['jumlah_kamar']) {
                throw ValidationException::withMessages([
                    'jumlah_kamar' => 'Jumlah kamar tidak bisa lebih sedikit dari booking aktif pada tanggal yang sama.',
                ]);
            }

            $this->pastikanNomorUnitTersediaDiHotel($kamar, (int) $validated['hotel_id']);

            if ($request->hasFile('gambar')) {
                $validated['gambar'] = $this->uploadGambar($request->file('gambar'), 'images/kamar');
            } else {
                unset($validated['gambar']);
            }

            $kamar->update($validated);
            $kamar->unitKamar()->update(['hotel_id' => $kamar->hotel_id]);
            $this->buatNomorKamarOtomatis($kamar, (int) $kamar->jumlah_kamar);
        });

        if ($request->hasFile('gambar')) {
            $this->hapusGambar($gambarLama, 'images/kamar');
        }

        return redirect()->route('admin.kamar.index')->with('success', 'Informasi kamar berhasil diperbarui.');
    }

    public function destroyKamar(Kamar $kamar): RedirectResponse
    {
        if ($kamar->booking()->exists()) {
            throw ValidationException::withMessages([
                'kamar' => 'Kamar tidak dapat dihapus karena masih memiliki riwayat booking.',
            ]);
        }

        $this->hapusGambar($kamar->gambar, 'images/kamar');
        $kamar->delete();

        return redirect()->route('admin.kamar.index')->with('success', 'Kamar berhasil dihapus.');
    }

    public function updateBookingStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,dikonfirmasi,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:255'],
            'unit_kamar_id' => ['nullable', 'integer', 'exists:unit_kamar,id'],
        ]);

        DB::transaction(function () use ($booking, $validated): void {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($booking->status === 'checkout') {
                throw ValidationException::withMessages([
                    'status' => 'Booking yang sudah checkout tidak dapat diubah.',
                ]);
            }

            $kamar = Kamar::query()->lockForUpdate()->findOrFail($booking->kamar_id);
            $unitKamarId = $validated['unit_kamar_id'] ?? $booking->unit_kamar_id;
            $statusBaru = $validated['status'];
            $statusSebelumnya = $booking->status;

            if ($unitKamarId !== null) {
                $unitKamar = UnitKamar::query()
                    ->where('kamar_id', $kamar->id)
                    ->lockForUpdate()
                    ->find($unitKamarId);

                if (! $unitKamar) {
                    throw ValidationException::withMessages([
                        'unit_kamar_id' => 'Nomor kamar tidak sesuai dengan tipe kamar booking ini.',
                    ]);
                }

                if (in_array($statusBaru, ['pending', 'dikonfirmasi'], true)) {
                    $unitSudahDipesan = $unitKamar->booking()
                        ->whereKeyNot($booking->id)
                        ->whereIn('status', self::STATUS_BOOKING_AKTIF)
                        ->where('check_in', '<', $booking->check_out)
                        ->where('check_out', '>', $booking->check_in)
                        ->exists();

                    if ($unitSudahDipesan) {
                        throw ValidationException::withMessages([
                            'unit_kamar_id' => 'Nomor kamar tersebut sudah digunakan booking lain pada tanggal yang sama.',
                        ]);
                    }
                }
            }

            if ($statusSebelumnya !== 'dikonfirmasi' && $statusBaru === 'dikonfirmasi') {
                if ($kamar->jumlah_kamar <= 0) {
                    throw ValidationException::withMessages([
                        'status' => 'Stok kamar sudah habis dan booking tidak dapat dikonfirmasi.',
                    ]);
                }

                if ($unitKamarId === null) {
                    throw ValidationException::withMessages([
                        'unit_kamar_id' => 'Pilih nomor kamar sebelum mengonfirmasi booking.',
                    ]);
                }

                $jumlahTerpesanLainnya = $kamar->booking()
                    ->whereKeyNot($booking->id)
                    ->whereIn('status', self::STATUS_BOOKING_AKTIF)
                    ->where('check_in', '<', $booking->check_out)
                    ->where('check_out', '>', $booking->check_in)
                    ->count();

                if ($jumlahTerpesanLainnya >= $kamar->jumlah_kamar) {
                    throw ValidationException::withMessages([
                        'status' => 'Kamar tidak lagi tersedia pada tanggal booking ini.',
                    ]);
                }
            }

            $validated['unit_kamar_id'] = $unitKamarId;
            $booking->update($validated);
        });

        return redirect()->route('admin.booking.index')->with('success', 'Status booking diperbarui.');
    }

    public function cancelBooking(Request $request, Booking $booking): RedirectResponse
    {
        DB::transaction(function () use ($request, $booking): void {
            $booking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            abort_unless($booking->user_id === $request->user()->id, 403);

            if ($booking->status !== 'pending') {
                throw ValidationException::withMessages([
                    'booking' => 'Booking hanya dapat dibatalkan saat masih menunggu konfirmasi.',
                ]);
            }

            $booking->update(['status' => 'dibatalkan']);
        });

        return back()->with('success', 'Booking berhasil dibatalkan.');
    }

    public function checkoutBooking(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        if (! $booking->completeCheckout()) {
            throw ValidationException::withMessages([
                'booking' => 'Checkout hanya dapat dilakukan untuk booking yang sudah dikonfirmasi.',
            ]);
        }

        return back()->with('success', 'Checkout berhasil. Terima kasih sudah menginap!');
    }

    public function bookingReceipt(Request $request, Booking $booking): View
    {
        abort_unless(
            $booking->user_id === $request->user()->id || $request->user()->role === 'admin',
            403,
        );

        Booking::checkoutExpired();
        $booking->refresh();

        abort_unless(in_array($booking->status, ['dikonfirmasi', 'checkout'], true), 404);

        $booking->load(['user', 'kamar.hotel', 'unitKamar']);
        $kodeBooking = 'BK-'.str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);

        return view('hotel.bukti_booking', compact('booking', 'kodeBooking'));
    }
}
