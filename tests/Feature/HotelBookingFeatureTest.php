<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hotel;
use App\Models\Kamar;
use App\Models\UnitKamar;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HotelBookingFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render_auth_forms(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Register')
            ->assertSee('Masuk ke DilzzHotel')
            ->assertSee('Masuk untuk melanjutkan ke akun DilzzHotel.')
            ->assertSee('Kembali')
            ->assertSee('auth-back-button')
            ->assertDontSee('stay-nav-links')
            ->assertDontSee('mengelola reservasi')
            ->assertSee(route('login.submit'));

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Register')
            ->assertSee('Buat akun DilzzHotel')
            ->assertSee('Kembali')
            ->assertSee('auth-back-button')
            ->assertDontSee('stay-nav-links')
            ->assertSee(route('register.submit'));
    }

    public function test_authenticated_navigation_uses_logout_label(): void
    {
        $hotel = $this->createHotel();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('Logout')
            ->assertDontSee('Keluar');
    }

    public function test_admin_cannot_create_a_second_hotel_or_delete_the_main_profile(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();

        $this->actingAs($admin)->get(route('admin.hotel.index'))
            ->assertOk()
            ->assertDontSee('Buat profil hotel')
            ->assertSee(route('admin.hotel.edit', $hotel));

        $this->post(route('admin.hotel.store'), [
            'nama_hotel' => 'Hotel Kedua',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Baru 2',
        ])->assertSessionHasErrors('nama_hotel');

        $this->assertDatabaseCount('hotel', 1);
        $this->delete('/admin/hotel/'.$hotel->id)->assertStatus(405);
        $this->assertDatabaseHas('hotel', ['id' => $hotel->id]);
    }

    public function test_migration_combines_existing_hotel_data_into_dilzzhotel(): void
    {
        $hotelUtama = $this->createHotel();
        $hotelUtama->update(['nama_hotel' => 'Ramayana']);
        $hotelKedua = $this->createHotel();
        $hotelKedua->update(['nama_hotel' => 'Melcury']);

        $this->createRoom($hotelUtama);
        $kamarKedua = $this->createRoom($hotelKedua, jumlahKamar: 2);
        $user = User::factory()->create();
        $booking = $this->createBooking($user, $kamarKedua, 'dikonfirmasi');
        $unitKamarId = $booking->unit_kamar_id;
        $favoritDibuatPada = now();
        DB::table('hotel_user')->insert([
            [
                'hotel_id' => $hotelUtama->id,
                'user_id' => $user->id,
                'created_at' => $favoritDibuatPada,
                'updated_at' => $favoritDibuatPada,
            ],
            [
                'hotel_id' => $hotelKedua->id,
                'user_id' => $user->id,
                'created_at' => $favoritDibuatPada,
                'updated_at' => $favoritDibuatPada,
            ],
        ]);

        $migration = require database_path('migrations/2026_11_25_105811_merge_to_single_dilzzhotel.php');
        $migration->up();

        $this->assertDatabaseCount('hotel', 1);
        $this->assertDatabaseHas('hotel', [
            'id' => $hotelUtama->id,
            'nama_hotel' => 'DilzzHotel',
        ]);
        $this->assertDatabaseHas('kamar', [
            'id' => $kamarKedua->id,
            'hotel_id' => $hotelUtama->id,
        ]);
        $this->assertDatabaseHas('unit_kamar', [
            'id' => $unitKamarId,
            'hotel_id' => $hotelUtama->id,
            'kamar_id' => $kamarKedua->id,
            'nomor_kamar' => '1002',
        ]);
        $this->assertDatabaseHas('booking', [
            'id' => $booking->id,
            'kamar_id' => $kamarKedua->id,
            'unit_kamar_id' => $unitKamarId,
            'status' => 'dikonfirmasi',
        ]);
        $this->assertDatabaseHas('hotel_user', [
            'hotel_id' => $hotelUtama->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('hotel', ['id' => $hotelKedua->id]);
        $this->assertDatabaseCount('hotel_user', 1);
        $this->assertDatabaseCount('kamar', 2);
        $this->assertDatabaseCount('booking', 1);
        $this->assertDatabaseCount('unit_kamar', 3);
    }

    public function test_user_can_book_a_room_and_the_total_is_saved(): void
    {
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 2, hargaPerMalam: 350000);
        $checkIn = now()->addDay()->toDateString();
        $checkOut = now()->addDays(3)->toDateString();

        $response = $this->actingAs($user)->post(route('booking.store', $kamar), [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $response->assertRedirect(route('home'));
        $this->assertDatabaseHas('booking', [
            'user_id' => $user->id,
            'kamar_id' => $kamar->id,
            'unit_kamar_id' => null,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'total_malam' => 2,
            'total_harga' => 700000,
            'status' => 'pending',
        ]);
    }

    public function test_user_cannot_book_a_room_type_that_is_full_for_the_selected_dates(): void
    {
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $checkIn = now()->addDay()->toDateString();
        $checkOut = now()->addDays(3)->toDateString();

        Booking::create([
            'user_id' => User::factory()->create()->id,
            'kamar_id' => $kamar->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'total_malam' => 2,
            'total_harga' => 400000,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($user)->post(route('booking.store', $kamar), [
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $response->assertSessionHasErrors('check_in');
        $this->assertDatabaseCount('booking', 1);
    }

    public function test_hotel_detail_shows_whatsapp_and_instagram_links(): void
    {
        $hotel = $this->createHotel();
        $hotel->update([
            'nomor_whatsapp' => '089531351199',
            'instagram_url' => 'https://www.instagram.com/ramayana/',
        ]);

        $this->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('wa.me/6289531351199')
            ->assertSee('https://www.instagram.com/ramayana/');
    }

    public function test_admin_cannot_save_a_non_http_instagram_link(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->post(route('admin.hotel.store'), [
            'nama_hotel' => 'Hotel Aman',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka',
            'instagram_url' => 'javascript:alert(1)',
        ])->assertSessionHasErrors('instagram_url');

        $this->assertDatabaseMissing('hotel', ['nama_hotel' => 'Hotel Aman']);
    }

    public function test_room_details_show_availability_for_selected_dates(): void
    {
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel, jumlahKamar: 1);
        $checkIn = now()->addDay()->toDateString();
        $checkOut = now()->addDays(3)->toDateString();

        Booking::create([
            'user_id' => User::factory()->create()->id,
            'kamar_id' => $kamar->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'total_malam' => 2,
            'total_harga' => 400000,
            'status' => 'dikonfirmasi',
        ]);

        $this->get(route('hotel.show', [
            'hotel' => $hotel,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]))
            ->assertOk()
            ->assertSee('0 kamar tersedia pada tanggal pilihan');
    }

    public function test_room_availability_counts_confirmed_bookings_when_extra_unit_exists(): void
    {
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel, jumlahKamar: 2);
        $unitKamar = UnitKamar::create([
            'hotel_id' => $hotel->id,
            'kamar_id' => $kamar->id,
            'nomor_kamar' => '1003',
        ]);
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();
        $booking = $this->createBooking(User::factory()->create(), $kamar, 'dikonfirmasi');
        $booking->update([
            'unit_kamar_id' => $unitKamar->id,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]);

        $this->get(route('hotel.show', [
            'hotel' => $hotel,
            'check_in' => $checkIn,
            'check_out' => $checkOut,
        ]))
            ->assertOk()
            ->assertSee('1 kamar tersedia pada tanggal pilihan');
    }

    public function test_confirmed_booking_does_not_reduce_availability_for_a_different_date_range(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel, jumlahKamar: 2);
        $booking = $this->createBooking(User::factory()->create(), $kamar);
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();
        $checkOutBerikutnya = now()->addDays(14)->toDateString();
        $booking->update(['check_in' => $checkIn, 'check_out' => $checkOut]);

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 2]);

        $this->get(route('hotel.show', [
            'hotel' => $hotel,
            'check_in' => $checkOut,
            'check_out' => $checkOutBerikutnya,
        ]))
            ->assertOk()
            ->assertSee('2 kamar tersedia pada tanggal pilihan');

        $user = User::factory()->create();
        $this->actingAs($user)->post(route('booking.store', $kamar), [
            'check_in' => $checkOut,
            'check_out' => $checkOutBerikutnya,
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('booking', [
            'user_id' => $user->id,
            'kamar_id' => $kamar->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 2]);
    }

    public function test_user_cannot_book_when_room_capacity_is_full_after_confirmation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking(User::factory()->create(), $kamar);
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();
        $booking->update(['check_in' => $checkIn, 'check_out' => $checkOut]);

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));

        $this->actingAs(User::factory()->create())
            ->post(route('booking.store', $kamar), [
                'check_in' => $checkIn,
                'check_out' => $checkOut,
            ])
            ->assertSessionHasErrors([
                'check_in' => 'Kamar sudah penuh pada tanggal yang dipilih. Silakan pilih tanggal lain.',
            ]);

        $this->assertDatabaseCount('booking', 1);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
    }

    public function test_api_preview_is_removed_while_the_json_endpoint_remains_available(): void
    {
        $hotel = $this->createHotel();
        $this->createRoom($hotel);

        $this->get('/api-hotel')->assertNotFound();

        $this->getJson('/api/hotel')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('total_hotel', 1)
            ->assertJsonPath('data.0.kamar.0.nama_kamar', 'Kamar Deluks');
    }

    public function test_home_opens_the_only_hotel_without_a_selection_page(): void
    {
        $hotel = $this->createHotel();

        $this->get(route('home'))
            ->assertRedirect(route('hotel.show', $hotel));
        $this->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('Kamar di '.$hotel->nama_hotel);
    }

    public function test_home_shows_setup_message_when_no_hotel_exists(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Profil DilzzHotel sedang disiapkan');
    }

    public function test_favorite_controls_and_routes_are_removed(): void
    {
        $user = User::factory()->create();
        $hotel = $this->createHotel();

        $this->actingAs($user)->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertDontSee('Simpan favorit')
            ->assertDontSee('fa-heart')
            ->assertDontSee('Favorit');

        $this->get('/favorit')->assertNotFound();
        $this->post('/hotel/'.$hotel->id.'/favorit')->assertNotFound();
    }

    public function test_admin_can_create_and_update_hotels_and_rooms(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();

        $this->actingAs($admin)->post(route('admin.hotel.store'), [
            'nama_hotel' => 'Hotel Pertama',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka 10',
            'deskripsi' => 'Dekat pusat kota',
            'instagram_url' => 'https://www.instagram.com/hotelpertama/',
        ])->assertRedirect(route('admin.hotel.index'));

        $hotel = Hotel::query()->firstOrFail();

        $this->actingAs($admin)->post(route('admin.kamar.store'), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Deluks',
            'tipe_kamar' => 'deluxe',
            'harga_per_malam' => 500000,
            'jumlah_kamar' => 3,
            'fasilitas' => 'Wi-Fi',
        ])->assertRedirect(route('admin.kamar.index'));

        $kamar = Kamar::query()->firstOrFail();
        $this->assertSame(['1001', '1002', '1003'], $kamar->unitKamar()->orderBy('nomor_kamar')->pluck('nomor_kamar')->all());
        $this->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('Standar')
            ->assertSee('Presidential Suite');

        $this->get(route('admin.hotel.edit', $hotel))
            ->assertOk()
            ->assertViewIs('admin.edit_hotel')
            ->assertSee('Edit hotel');
        $this->get(route('admin.kamar.edit', $kamar))
            ->assertOk()
            ->assertViewIs('admin.edit_kamar')
            ->assertSee('Edit kamar');

        $this->patch(route('admin.hotel.update', $hotel), [
            'nama_hotel' => 'Hotel Diperbarui',
            'kota' => 'Jakarta',
            'alamat' => 'Jalan Baru 5',
            'deskripsi' => 'Deskripsi baru',
            'nomor_whatsapp' => '089531351199',
        ])->assertRedirect(route('admin.hotel.index'));

        $this->patch(route('admin.kamar.update', $kamar), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Suite',
            'tipe_kamar' => 'suite',
            'harga_per_malam' => 750000,
            'jumlah_kamar' => 4,
            'fasilitas' => 'Wi-Fi dan sarapan',
        ])->assertRedirect(route('admin.kamar.index'));

        $this->assertDatabaseHas('unit_kamar', [
            'kamar_id' => $kamar->id,
            'nomor_kamar' => '1004',
        ]);

        $this->post(route('admin.kamar.store'), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Standar',
            'tipe_kamar' => 'standar',
            'harga_per_malam' => 300000,
            'jumlah_kamar' => 1,
        ])->assertRedirect(route('admin.kamar.index'));

        $this->assertDatabaseHas('unit_kamar', [
            'hotel_id' => $hotel->id,
            'nomor_kamar' => '1005',
        ]);
        $this->assertDatabaseHas('hotel', [
            'id' => $hotel->id,
            'nama_hotel' => 'Hotel Diperbarui',
            'kota' => 'Jakarta',
            'instagram_url' => 'https://www.instagram.com/hotelpertama/',
        ]);
        $this->assertDatabaseHas('kamar', [
            'id' => $kamar->id,
            'nama_kamar' => 'Kamar Suite',
            'tipe_kamar' => 'suite',
            'harga_per_malam' => 750000,
            'jumlah_kamar' => 4,
        ]);

        $this->get(route('admin.hotel.index'))->assertOk()->assertSee('Hotel Diperbarui');
    }

    public function test_room_numbers_start_at_1001_and_continue_across_room_types(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();

        $this->actingAs($admin)->post(route('admin.kamar.store'), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Deluks',
            'tipe_kamar' => 'deluxe',
            'harga_per_malam' => 500000,
            'jumlah_kamar' => 30,
            'fasilitas' => 'Wi-Fi',
        ])->assertRedirect(route('admin.kamar.index'));

        $kamarDeluks = Kamar::query()->where('tipe_kamar', 'deluxe')->firstOrFail();
        $this->assertSame('1001', $kamarDeluks->unitKamar()->orderBy('nomor_kamar')->value('nomor_kamar'));
        $this->assertSame('1030', $kamarDeluks->unitKamar()->orderByDesc('nomor_kamar')->value('nomor_kamar'));

        $this->post(route('admin.kamar.store'), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Suite',
            'tipe_kamar' => 'suite',
            'harga_per_malam' => 750000,
            'jumlah_kamar' => 2,
            'fasilitas' => 'Wi-Fi dan sarapan',
        ])->assertRedirect(route('admin.kamar.index'));

        $kamarSuite = Kamar::query()->where('tipe_kamar', 'suite')->firstOrFail();
        $this->assertSame(['1031', '1032'], $kamarSuite->unitKamar()->orderBy('nomor_kamar')->pluck('nomor_kamar')->all());
    }

    public function test_admin_dashboard_booking_hotel_and_room_pages_are_separate(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel);
        $booking = $this->createBooking(User::factory()->create(), $kamar);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard admin')
            ->assertSee('Kelola booking')
            ->assertDontSee('Tambahkan hotel')
            ->assertDontSee($booking->user->email);

        $this->get(route('admin.booking.index'))
            ->assertOk()
            ->assertSee('Booking')
            ->assertSee($booking->user->email)
            ->assertDontSee('Tambahkan hotel');

        $this->get(route('admin.hotel.index'))
            ->assertOk()
            ->assertSee('Profil hotel')
            ->assertSee($hotel->nama_hotel)
            ->assertDontSee('Daftarkan kamar');

        $this->get(route('admin.kamar.index'))
            ->assertOk()
            ->assertSee('Daftarkan kamar')
            ->assertSee($kamar->nama_kamar);
    }

    public function test_admin_navigation_shows_hotel_and_hides_favorites(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSeeHtml('<div class="stay-nav-links">')
            ->assertSeeHtml('<i class="fa-solid fa-bed"></i> Hotel</a>')
            ->assertDontSee('Favorit');

        $this->actingAs(User::factory()->create())->get(route('home'))
            ->assertRedirect(route('hotel.show', $hotel));

        $this->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSeeHtml('<div class="stay-nav-links">')
            ->assertDontSee('Favorit')
            ->assertDontSee('fa-heart');
    }

    public function test_admin_does_not_see_room_booking_controls(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel);

        $this->actingAs($admin)->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertDontSee(route('booking.store', $kamar))
            ->assertDontSee('Booking kamar');

        $this->actingAs(User::factory()->create())->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee(route('booking.store', $kamar))
            ->assertSee('Booking kamar');
    }

    public function test_users_can_expand_room_and_booking_details_without_exposing_other_users_bookings(): void
    {
        $hotel = $this->createHotel();
        $kamar = $this->createRoom($hotel);
        $kamar->update(['fasilitas' => 'Wi-Fi dan AC']);
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $this->createBooking($user, $kamar);
        $bookingMilikUserLain = $this->createBooking($otherUser, $kamar);
        $bookingMilikUserLain->update(['catatan_admin' => 'Catatan pribadi milik user lain']);

        $this->actingAs($user)->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('Lihat detail kamar')
            ->assertSee('name="detail-hotel"', false)
            ->assertSee('Fasilitas kamar')
            ->assertSee('Wi-Fi dan AC')
            ->assertDontSee('<dt>Harga per malam</dt>', false)
            ->assertDontSee('<dt>Jumlah unit kamar</dt>', false)
            ->assertDontSee('<dt>Ketersediaan</dt>', false)
            ->assertSee('Lihat detail booking')
            ->assertSee('Nama pemesan')
            ->assertSee('Catatan admin')
            ->assertDontSee('Catatan pribadi milik user lain');
    }

    public function test_missing_hotel_and_room_images_use_local_fallbacks(): void
    {
        $hotel = $this->createHotel();
        $hotel->update(['gambar' => 'foto-hotel-tidak-ada.jpg']);
        $kamar = $this->createRoom($hotel);
        $kamar->update(['gambar' => 'foto-kamar-tidak-ada.jpg']);

        $this->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee(asset('images/hotel/default.svg'), false)
            ->assertSee(asset('images/kamar/default.svg'), false)
            ->assertDontSee('images.unsplash.com');
    }

    public function test_admin_cannot_submit_a_booking(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 1);

        $this->actingAs($admin)->post(route('booking.store', $kamar), [
            'check_in' => now()->addDay()->toDateString(),
            'check_out' => now()->addDays(2)->toDateString(),
        ])->assertForbidden();

        $this->assertDatabaseCount('booking', 0);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
    }

    public function test_admin_home_hides_personal_booking_history(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom();
        $hotel = $kamar->hotel;
        $booking = $this->createBooking($admin, $kamar);

        $this->actingAs($admin)->get(route('home'))
            ->assertRedirect(route('hotel.show', $hotel));
        $this->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertDontSee('Booking saya')
            ->assertDontSee(route('booking.cancel', $booking));

        $this->actingAs(User::factory()->create())->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('Booking saya');
    }

    public function test_admin_dashboard_shows_inventory_pending_and_estimated_income_total(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 4);
        $user = User::factory()->create();
        $this->createBooking($user, $kamar, 'dikonfirmasi', 425000);
        $this->createBooking($user, $kamar, 'pending', 225000);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total hotel')
            ->assertSee('Total kamar')
            ->assertSee('Booking pending')
            ->assertSee('Estimasi pendapatan')
            ->assertSeeInOrder(['Total hotel', '1', 'Total kamar', '4', 'Booking pending', '1', 'Estimasi pendapatan'])
            ->assertSee('Rp425.000');
    }

    public function test_room_capacity_remains_unchanged_when_booking_status_transitions(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking($user, $kamar);

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));
        $this->get(route('admin.booking.index'))
            ->assertOk()
            ->assertSee('Nama kamar')
            ->assertSee('Kamar Deluks')
            ->assertSee('Nomor 1001');
        $this->assertSame(1, $kamar->fresh()->jumlah_kamar);

        $this->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertSame(1, $kamar->fresh()->jumlah_kamar);

        $this->patch(route('admin.booking.update', $booking), [
            'status' => 'pending',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertSame(1, $kamar->fresh()->jumlah_kamar);

        $this->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertSame(1, $kamar->fresh()->jumlah_kamar);

        $this->patch(route('admin.booking.update', $booking), [
            'status' => 'ditolak',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertSame(1, $kamar->fresh()->jumlah_kamar);
    }

    public function test_user_can_checkout_confirmed_booking_early_without_changing_room_capacity(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking($user, $kamar);

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);

        $this->actingAs(User::factory()->create())
            ->patch(route('booking.checkout', $booking))
            ->assertForbidden();

        $this->actingAs($user)->patch(route('booking.checkout', $booking))->assertRedirect();
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'checkout']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);

        $this->patch(route('booking.checkout', $booking))
            ->assertSessionHasErrors([
                'booking' => 'Checkout hanya dapat dilakukan untuk booking yang sudah dikonfirmasi.',
            ]);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);

        $this->get(route('hotel.show', $kamar->hotel))
            ->assertOk()
            ->assertSee('SUDAH CHECKOUT')
            ->assertDontSee(route('booking.checkout', $booking))
            ->assertSee(route('booking.receipt', $booking));
        $this->get(route('booking.receipt', $booking))->assertOk();

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'pending',
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Rp400.000');
    }

    public function test_user_cannot_checkout_another_users_or_pending_booking(): void
    {
        $owner = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 2);
        $booking = $this->createBooking($owner, $kamar);

        $this->actingAs(User::factory()->create())
            ->patch(route('booking.checkout', $booking))
            ->assertForbidden();

        $this->actingAs($owner)
            ->patch(route('booking.checkout', $booking))
            ->assertSessionHasErrors('booking');
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'pending']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 2]);
    }

    public function test_scheduler_checks_out_bookings_on_the_checkout_date(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2027, 1, 10)->setTime(23, 59));

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking($user, $kamar);
        $booking->update([
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-11',
            'total_malam' => 1,
            'total_harga' => 200000,
        ]);

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
        ])->assertRedirect(route('admin.booking.index'));

        $this->assertSame(0, Artisan::call('schedule:run'));
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'dikonfirmasi']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);

        $this->travelTo(now('Asia/Jakarta')->setDate(2027, 1, 11)->setTime(0, 1));
        $this->assertSame(0, Artisan::call('schedule:run'));
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'checkout']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);

        $this->assertSame(0, Artisan::call('schedule:run'));
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
    }

    public function test_user_cannot_create_booking_when_room_stock_is_empty(): void
    {
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 0);

        $this->actingAs($user)->post(route('booking.store', $kamar), [
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
        ])->assertSessionHasErrors([
            'check_in' => 'Kamar sudah penuh dan tidak tersedia untuk dipesan.',
        ]);

        $this->assertDatabaseCount('booking', 0);
    }

    public function test_admin_cannot_confirm_booking_when_room_stock_is_empty(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $booking = $this->createBooking(User::factory()->create(), $this->createRoom(jumlahKamar: 0));

        $this->actingAs($admin)
            ->patch(route('admin.booking.update', $booking), ['status' => 'dikonfirmasi'])
            ->assertSessionHasErrors([
                'status' => 'Stok kamar sudah habis dan booking tidak dapat dikonfirmasi.',
            ]);

        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'pending']);
        $this->assertDatabaseHas('kamar', ['id' => $booking->kamar_id, 'jumlah_kamar' => 0]);
    }

    public function test_admin_can_assign_a_physical_room_number_before_confirming_a_legacy_booking(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking(User::factory()->create(), $kamar);
        $booking->update(['unit_kamar_id' => null]);
        $unitKamar = $kamar->unitKamar()->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
            'unit_kamar_id' => $unitKamar->id,
        ])->assertRedirect(route('admin.booking.index'));

        $this->assertDatabaseHas('booking', [
            'id' => $booking->id,
            'status' => 'dikonfirmasi',
            'unit_kamar_id' => $unitKamar->id,
        ]);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
    }

    public function test_admin_cannot_confirm_a_legacy_booking_beyond_room_capacity(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $bookingTerkonfirmasi = $this->createBooking(User::factory()->create(), $kamar, 'dikonfirmasi');
        $bookingTerkonfirmasi->update(['unit_kamar_id' => null]);
        $bookingPending = $this->createBooking(User::factory()->create(), $kamar);
        $bookingPending->update(['unit_kamar_id' => null]);

        $this->actingAs($admin)->patch(route('admin.booking.update', $bookingPending), [
            'status' => 'dikonfirmasi',
            'unit_kamar_id' => $kamar->unitKamar()->firstOrFail()->id,
        ])->assertSessionHasErrors([
            'status' => 'Kamar tidak lagi tersedia pada tanggal booking ini.',
        ]);

        $this->assertDatabaseHas('booking', ['id' => $bookingPending->id, 'status' => 'pending']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 1]);
    }

    public function test_user_sees_the_admin_assigned_room_number_after_confirmation(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $user = User::factory()->create();
        $kamar = $this->createRoom(jumlahKamar: 1);
        $booking = $this->createBooking($user, $kamar);
        $booking->update(['unit_kamar_id' => null]);

        $this->actingAs($user)->get(route('hotel.show', $kamar->hotel))
            ->assertOk()
            ->assertSee('Nomor kamar ditentukan setelah booking dikonfirmasi.')
            ->assertDontSee('Nomor kamar: 1001');

        $this->actingAs($admin)->patch(route('admin.booking.update', $booking), [
            'status' => 'dikonfirmasi',
            'unit_kamar_id' => $kamar->unitKamar()->firstOrFail()->id,
        ])->assertRedirect(route('admin.booking.index'));

        $this->actingAs($user)->get(route('hotel.show', $kamar->hotel))
            ->assertOk()
            ->assertSee('Nomor kamar: 1001');
    }

    public function test_admin_cannot_assign_a_room_number_already_used_for_overlapping_booking(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 2);
        $bookingTerkonfirmasi = $this->createBooking(User::factory()->create(), $kamar, 'dikonfirmasi');
        $bookingMenunggu = $this->createBooking(User::factory()->create(), $kamar);
        $bookingMenunggu->update(['unit_kamar_id' => null]);

        $this->actingAs($admin)->patch(route('admin.booking.update', $bookingMenunggu), [
            'status' => 'dikonfirmasi',
            'unit_kamar_id' => $bookingTerkonfirmasi->unit_kamar_id,
        ])->assertSessionHasErrors([
            'unit_kamar_id' => 'Nomor kamar tersebut sudah digunakan booking lain pada tanggal yang sama.',
        ]);

        $this->assertDatabaseHas('booking', [
            'id' => $bookingMenunggu->id,
            'status' => 'pending',
            'unit_kamar_id' => null,
        ]);
    }

    public function test_user_can_cancel_only_their_pending_booking(): void
    {
        $user = User::factory()->create();
        $kamar = $this->createRoom();
        $booking = $this->createBooking($user, $kamar);

        $this->patch(route('booking.cancel', $booking))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->patch(route('booking.cancel', $booking))
            ->assertForbidden();
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'pending']);

        $this->actingAs($user)
            ->patch(route('booking.cancel', $booking))
            ->assertRedirect();
        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'dibatalkan']);
    }

    public function test_user_can_view_receipt_only_for_their_confirmed_booking(): void
    {
        $user = User::factory()->create();
        $kamar = $this->createRoom();
        $booking = $this->createBooking($user, $kamar, 'dikonfirmasi', 400000);

        $this->get(route('booking.receipt', $booking))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())
            ->get(route('booking.receipt', $booking))
            ->assertForbidden();
        $this->actingAs($user)
            ->get(route('booking.receipt', $booking))
            ->assertOk()
            ->assertSee('BK-'.str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT))
            ->assertSee($user->name)
            ->assertSee('Hotel Contoh')
            ->assertSee('Kamar Deluks')
            ->assertSee('nomor 1001')
            ->assertSee('Rp400.000');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $this->actingAs($admin)->get(route('booking.receipt', $booking))->assertOk();
    }

    public function test_user_cannot_cancel_a_confirmed_booking(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking($user, $this->createRoom(), 'dikonfirmasi');

        $this->actingAs($user)
            ->patch(route('booking.cancel', $booking))
            ->assertSessionHasErrors([
                'booking' => 'Booking hanya dapat dibatalkan saat masih menunggu konfirmasi.',
            ]);

        $this->assertDatabaseHas('booking', ['id' => $booking->id, 'status' => 'dikonfirmasi']);
    }

    public function test_booking_receipt_is_not_available_before_confirmation(): void
    {
        $user = User::factory()->create();
        $booking = $this->createBooking($user, $this->createRoom());

        $this->actingAs($user)
            ->get(route('booking.receipt', $booking))
            ->assertNotFound();
    }

    public function test_room_listing_can_filter_type_and_sort_by_price(): void
    {
        $hotel = $this->createHotel();
        $hotel->kamar()->create([
            'nama_kamar' => 'Suite Mahal',
            'tipe_kamar' => 'Suite',
            'harga_per_malam' => 800000,
            'jumlah_kamar' => 1,
        ]);
        $hotel->kamar()->create([
            'nama_kamar' => 'Suite Murah',
            'tipe_kamar' => 'Suite',
            'harga_per_malam' => 500000,
            'jumlah_kamar' => 1,
        ]);
        $hotel->kamar()->create([
            'nama_kamar' => 'Kamar Deluks',
            'tipe_kamar' => 'Deluks',
            'harga_per_malam' => 300000,
            'jumlah_kamar' => 1,
        ]);

        $this->get(route('hotel.show', [
            'hotel' => $hotel,
            'tipe_kamar' => 'Suite',
            'urut_harga' => 'termurah',
        ]))
            ->assertOk()
            ->assertSee('Pilih tipe kamar')
            ->assertSeeInOrder(['Suite Murah', 'Suite Mahal'])
            ->assertDontSee('Kamar Deluks');

        $this->get(route('hotel.show', [
            'hotel' => $hotel,
            'tipe_kamar' => 'Suite',
            'urut_harga' => 'termahal',
        ]))
            ->assertOk()
            ->assertSeeInOrder(['Suite Mahal', 'Suite Murah'])
            ->assertDontSee('Kamar Deluks');
    }

    public function test_authenticated_room_detail_includes_live_price_estimate(): void
    {
        $user = User::factory()->create();
        $hotel = $this->createHotel();
        $this->createRoom($hotel, hargaPerMalam: 250000);

        $this->actingAs($user)->get(route('hotel.show', $hotel))
            ->assertOk()
            ->assertSee('data-harga-per-malam')
            ->assertSee('Pilih tanggal untuk melihat estimasi harga.')
            ->assertSee('Intl.NumberFormat');
    }

    public function test_hotel_and_room_updates_keep_existing_images_when_no_new_image_is_uploaded(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $hotel = Hotel::create([
            'nama_hotel' => 'Hotel Lama',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka',
            'gambar' => 'hotel-lama.webp',
        ]);
        $kamar = $this->createRoom($hotel);
        $kamar->update(['gambar' => 'kamar-lama.webp']);

        $this->actingAs($admin)->patch(route('admin.hotel.update', $hotel), [
            'nama_hotel' => 'Hotel Baru',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka',
        ])->assertRedirect(route('admin.hotel.index'));
        $this->patch(route('admin.kamar.update', $kamar), [
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Deluks',
            'tipe_kamar' => 'Deluks',
            'harga_per_malam' => 200000,
            'jumlah_kamar' => 1,
        ])->assertRedirect(route('admin.kamar.index'));

        $this->assertDatabaseHas('hotel', ['id' => $hotel->id, 'gambar' => 'hotel-lama.webp']);
        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'gambar' => 'kamar-lama.webp']);
    }

    public function test_regular_user_cannot_manage_hotel_inventory(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('admin.hotel.store'), [
            'nama_hotel' => 'Hotel Ilegal',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka 10',
        ])->assertForbidden();

        $this->assertDatabaseMissing('hotel', ['nama_hotel' => 'Hotel Ilegal']);
    }

    public function test_console_command_can_grant_admin_access_to_an_existing_account(): void
    {
        $user = User::factory()->create();

        $this->artisan('app:make-admin', ['email' => $user->email])
            ->assertSuccessful();

        $user->refresh();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($user)->post(route('admin.hotel.store'), [
            'nama_hotel' => 'Hotel dari Admin',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka 10',
        ])->assertRedirect(route('admin.hotel.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => 'admin',
        ]);
        $this->assertDatabaseHas('hotel', ['nama_hotel' => 'Hotel dari Admin']);
    }

    public function test_console_command_does_not_create_an_account_for_an_unknown_email(): void
    {
        $this->artisan('app:make-admin', ['email' => 'missing@example.com'])
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'missing@example.com']);
    }

    public function test_admin_cannot_reduce_room_stock_below_existing_overlapping_bookings(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 2);
        $checkIn = now()->addDay()->toDateString();
        $checkOut = now()->addDays(3)->toDateString();

        foreach (range(1, 2) as $index) {
            Booking::create([
                'user_id' => User::factory()->create()->id,
                'kamar_id' => $kamar->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'total_malam' => 2,
                'total_harga' => 400000,
                'status' => 'pending',
            ]);
        }

        $this->actingAs($admin)->patch(route('admin.kamar.update', $kamar), [
            'hotel_id' => $kamar->hotel_id,
            'nama_kamar' => $kamar->nama_kamar,
            'tipe_kamar' => $kamar->tipe_kamar,
            'harga_per_malam' => $kamar->harga_per_malam,
            'jumlah_kamar' => 1,
        ])->assertSessionHasErrors('jumlah_kamar');

        $this->assertDatabaseHas('kamar', [
            'id' => $kamar->id,
            'jumlah_kamar' => 2,
        ]);
    }

    public function test_admin_cannot_reduce_room_capacity_below_a_confirmed_booking_overlap(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom(jumlahKamar: 2);
        $this->createBooking(User::factory()->create(), $kamar, 'dikonfirmasi');
        $this->createBooking(User::factory()->create(), $kamar, 'dikonfirmasi');

        $this->actingAs($admin)->patch(route('admin.kamar.update', $kamar), [
            'hotel_id' => $kamar->hotel_id,
            'nama_kamar' => $kamar->nama_kamar,
            'tipe_kamar' => $kamar->tipe_kamar,
            'harga_per_malam' => $kamar->harga_per_malam,
            'jumlah_kamar' => 1,
        ])->assertSessionHasErrors('jumlah_kamar');

        $this->assertDatabaseHas('kamar', ['id' => $kamar->id, 'jumlah_kamar' => 2]);
    }

    public function test_admin_room_update_adds_numbers_without_changing_existing_room_numbers(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $kamar = $this->createRoom();

        $this->actingAs($admin)->patch(route('admin.kamar.update', $kamar), [
            'hotel_id' => $kamar->hotel_id,
            'nama_kamar' => $kamar->nama_kamar,
            'tipe_kamar' => $kamar->tipe_kamar,
            'harga_per_malam' => $kamar->harga_per_malam,
            'jumlah_kamar' => 2,
        ])->assertRedirect(route('admin.kamar.index'));

        $this->assertDatabaseHas('unit_kamar', [
            'kamar_id' => $kamar->id,
            'nomor_kamar' => '1001',
        ]);
        $this->assertDatabaseHas('unit_kamar', [
            'kamar_id' => $kamar->id,
            'nomor_kamar' => '1002',
        ]);
    }

    private function createHotel(): Hotel
    {
        return Hotel::create([
            'nama_hotel' => 'Hotel Contoh',
            'kota' => 'Bandung',
            'alamat' => 'Jalan Merdeka 10',
        ]);
    }

    private function createRoom(?Hotel $hotel = null, int $jumlahKamar = 1, int $hargaPerMalam = 200000): Kamar
    {
        $hotel ??= $this->createHotel();

        $kamar = Kamar::create([
            'hotel_id' => $hotel->id,
            'nama_kamar' => 'Kamar Deluks',
            'tipe_kamar' => 'Deluks',
            'harga_per_malam' => $hargaPerMalam,
            'jumlah_kamar' => $jumlahKamar,
        ]);

        for ($nomor = 1; $nomor <= $kamar->jumlah_kamar; $nomor++) {
            UnitKamar::create([
                'hotel_id' => $kamar->hotel_id,
                'kamar_id' => $kamar->id,
                'nomor_kamar' => (string) (1000 + $nomor),
            ]);
        }

        return $kamar;
    }

    private function createBooking(User $user, Kamar $kamar, string $status = 'pending', int $totalHarga = 400000): Booking
    {
        return Booking::create([
            'user_id' => $user->id,
            'kamar_id' => $kamar->id,
            'unit_kamar_id' => $kamar->unitKamar()->first()?->id,
            'check_in' => '2027-01-10',
            'check_out' => '2027-01-12',
            'total_malam' => 2,
            'total_harga' => $totalHarga,
            'status' => $status,
        ]);
    }
}
