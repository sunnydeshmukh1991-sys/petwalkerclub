<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Booking;
use App\Models\PetType;
use App\Models\Setting;
use App\Models\SurgeRule;
use App\Models\User;
use App\Models\WalkerProfile;
use App\Services\Pricing;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->seed(DemoSeeder::class);
        Setting::put('cashfree_app_id', 'TEST_APP', true);
        Setting::put('cashfree_secret_key', 'TEST_SECRET', true);
        Http::fake([
            'sandbox.cashfree.com/pg/orders/*/payments' => Http::response([['payment_status' => 'SUCCESS', 'cf_payment_id' => 99, 'payment_group' => 'upi']]),
            'sandbox.cashfree.com/pg/orders/*/refunds' => Http::response(['refund_id' => 'x', 'refund_status' => 'PENDING']),
            'sandbox.cashfree.com/pg/orders/*' => Http::response(['order_status' => 'PAID']),
            'sandbox.cashfree.com/pg/orders' => Http::response(['cf_order_id' => 123, 'payment_session_id' => 'session_abc', 'order_status' => 'ACTIVE']),
            '*' => Http::response([], 200),
        ]);
    }

    protected function owner(): User { return User::where('phone', '9000000001')->first(); }
    protected function walker(): User { return User::where('phone', '9000000002')->first(); }
    protected function admin(): User { return User::where('role', 'admin')->first(); }

    public function test_public_pages_render(): void
    {
        foreach (['/', '/become-a-walker', '/terms', '/privacy', '/refunds', '/contact', '/login', '/walker/login', '/admin/login', '/firebase-messaging-sw.js'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/install')->assertRedirect(route('admin.login')); // locked after install
    }

    public function test_otp_login_creates_owner_and_blocks_wrong_role(): void
    {
        $this->postJson('/otp/send', ['phone' => '98765 43210', 'role' => 'owner'])->assertOk()->assertJson(['is_new' => true]);
        $this->postJson('/otp/verify', ['phone' => '9876543210', 'otp' => '000000', 'role' => 'owner'])->assertStatus(422);
        $this->postJson('/otp/verify', ['phone' => '9876543210', 'otp' => '123456', 'role' => 'owner', 'name' => 'Neha'])->assertOk();
        $this->assertAuthenticated();
        $this->assertSame('owner', User::where('phone', '9876543210')->value('role'));

        auth()->logout();
        $this->postJson('/otp/send', ['phone' => '9000000002', 'role' => 'owner'])->assertStatus(422); // walker number on owner login
        $this->postJson('/otp/send', ['phone' => '12345', 'role' => 'owner'])->assertStatus(422);
    }

    public function test_banned_user_cannot_use_app(): void
    {
        $o = $this->owner();
        $o->update(['status' => 'banned']);
        $this->actingAs($o)->get('/app')->assertRedirect(route('login'));
        $this->postJson('/otp/send', ['phone' => $o->phone, 'role' => 'owner'])->assertStatus(403);
    }

    public function test_role_isolation(): void
    {
        $this->actingAs($this->owner())->get('/admin')->assertRedirect(route('owner.home'));
        $this->actingAs($this->owner())->get('/walker')->assertRedirect(route('owner.home'));
        $this->actingAs($this->walker())->get('/app')->assertRedirect(route('walker.home'));
        $this->get('/admin/bookings')->assertRedirect();
    }

    public function test_full_booking_lifecycle_with_ratings(): void
    {
        $owner = $this->owner();
        $pet = $owner->pets()->first();
        $area = Area::first();

        $this->actingAs($owner);
        foreach (['/app', '/app/pets', '/app/pets/new', '/app/book', '/app/bookings', '/app/profile', '/notifications'] as $u) $this->get($u)->assertOk();

        $q = $this->postJson('/app/book/quote', ['pet_id' => $pet->id, 'area_id' => $area->id, 'type' => 'instant', 'hours' => 2])->assertOk()->json();
        $this->assertCount(2, $q['walkers']);
        $this->assertEquals(598, $q['quote']['total']);

        $r = $this->postJson('/app/book', ['pet_id' => $pet->id, 'area_id' => $area->id, 'type' => 'instant', 'hours' => 2, 'address' => '12 Park Lane, Andheri', 'walker_id' => $this->walker()->id])->assertOk();
        $b = Booking::latest('id')->first();
        $this->assertSame('pending_payment', $b->status);
        $this->assertSame($this->walker()->id, $b->preferred_walker_id);

        $this->get(route('owner.bookings.pay', $b))->assertOk()->assertSee('session_abc');
        $orderId = $b->payments()->first()->order_id;
        $this->get(route('owner.bookings.paid', $b).'?order_id='.$orderId)->assertRedirect(route('owner.bookings.show', $b));
        $this->get(route('owner.bookings.show', $b))->assertOk()->assertSee('Estimated time to find a walker')->assertSee('refunded within 2 days');
        $this->assertSame(5, $b->fresh()->searchEstimate()['eta_minutes']);
        $this->get('/app/book')->assertSee('subject to availability of the walker');
        $b->refresh();
        $this->assertSame('searching', $b->status);
        $this->assertSame('paid', $b->payment_status);
        $this->get(route('owner.bookings.show', $b))->assertOk()->assertSee('Finding your walker');

        // other walker cannot see a request addressed to a preferred walker
        $other = User::where('phone', '9000000003')->first();
        $this->actingAs($other)->post(route('walker.jobs.action', [$b, 'accept']))->assertSessionHas('error');

        $w = $this->walker();
        $this->actingAs($w);
        foreach (['/walker', '/walker/requests', '/walker/jobs', '/walker/earnings', '/walker/kyc', route('walker.jobs.show', $b)] as $u) $this->get($u)->assertOk();
        $this->post(route('walker.jobs.action', [$b, 'accept']))->assertSessionHas('success');
        $this->assertSame('accepted', $b->fresh()->status);

        $this->post(route('walker.jobs.action', [$b, 'start']), ['otp' => '0000'])->assertSessionHas('error');
        $this->post(route('walker.jobs.action', [$b, 'start']), ['otp' => $b->start_otp])->assertSessionHas('success');
        $this->assertSame('ongoing', $b->fresh()->status);
        $this->get(route('walker.jobs.show', $b))->assertOk();
        $this->post(route('walker.jobs.action', [$b, 'complete']))->assertSessionHas('success');
        $this->assertSame('completed', $b->fresh()->status);

        $this->post(route('walker.jobs.rate', $b), ['stars' => 4, 'comment' => 'Sweet family'])->assertSessionHas('success');
        $this->post(route('walker.jobs.rate', $b), ['stars' => 5])->assertSessionHas('error'); // only once
        $this->actingAs($owner)->post(route('owner.bookings.rate', $b), ['stars' => 5])->assertSessionHas('success');
        $this->assertEquals(5.0, $w->fresh()->rating_avg);
        $this->assertEquals(4.0, $owner->fresh()->rating_avg);

        $this->actingAs($this->admin());
        $this->get(route('admin.bookings.show', $b))->assertOk();
        $this->post(route('admin.bookings.payout', $b))->assertSessionHas('success');
        $this->assertTrue($b->fresh()->walker_paid_out);
    }

    public function test_owner_cannot_see_other_owners_booking(): void
    {
        $b = $this->makePaidBooking();
        $stranger = User::create(['phone' => '9111111111', 'role' => 'owner', 'name' => 'X']);
        $this->actingAs($stranger)->get(route('owner.bookings.show', $b))->assertNotFound();
    }

    public function test_cancel_refunds_and_first_accept_wins(): void
    {
        $b = $this->makePaidBooking();
        $w1 = $this->walker();
        $w2 = User::where('phone', '9000000003')->first();
        $this->actingAs($w1)->post(route('walker.jobs.action', [$b, 'accept']))->assertSessionHas('success');
        $this->actingAs($w2)->post(route('walker.jobs.action', [$b, 'accept']))->assertSessionHas('error');
        $this->assertSame($w1->id, $b->fresh()->walker_id);

        $this->actingAs($this->owner())->post(route('owner.bookings.cancel', $b))->assertSessionHas('success');
        $b->refresh();
        $this->assertSame('cancelled', $b->status);
        $this->assertSame('refunded', $b->payment_status);
    }

    public function test_walker_release_and_expiry(): void
    {
        $b = $this->makePaidBooking();
        $w = $this->walker();
        $this->actingAs($w)->post(route('walker.jobs.action', [$b, 'accept']));
        $this->post(route('walker.jobs.action', [$b, 'release']))->assertSessionHas('success');
        $this->assertSame('searching', $b->fresh()->status);
        Booking::whereKey($b->id)->update(['updated_at' => now()->subHour()]);
        $this->artisan('bookings:expire')->assertSuccessful();
        $this->assertSame('cancelled', $b->fresh()->status);
    }

    public function test_surge_pricing_picks_highest_matching_rule(): void
    {
        $area = Area::first();
        $dog = PetType::where('name', 'Dog')->first();
        SurgeRule::create(['name' => 'Rush', 'multiplier' => 1.5, 'is_active' => true]);
        SurgeRule::create(['name' => 'Instant', 'multiplier' => 1.2, 'instant_only' => true, 'is_active' => true]);
        SurgeRule::create(['name' => 'Off', 'multiplier' => 3, 'is_active' => false]);
        $q = Pricing::quote($area, $dog, now(), 1, true);
        $this->assertEquals(1.5, $q['surge_multiplier']);
        $this->assertEquals(448.5, $q['total']);
        $this->assertEquals(round(448.5 * .2, 2), $q['platform_fee']);
    }

    public function test_walker_kyc_submission_and_admin_approval(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->postJson('/otp/send', ['phone' => '9222222222', 'role' => 'walker'])->assertOk();
        $this->postJson('/otp/verify', ['phone' => '9222222222', 'otp' => '123456', 'role' => 'walker', 'name' => 'New Walker'])->assertOk()->assertJsonPath('redirect', route('walker.kyc'));
        $u = User::where('phone', '9222222222')->first();
        $this->get('/walker')->assertRedirect(route('walker.kyc'));
        $this->get('/walker/requests')->assertRedirect(route('walker.kyc'));

        $this->post('/walker/kyc', [
            'name' => 'New Walker', 'bio' => 'I love dogs', 'experience_years' => 2, 'dob' => '1995-05-05', 'address' => 'Mumbai',
            'areas' => [Area::first()->id], 'pet_types' => [PetType::first()->id], 'id_type' => 'aadhaar', 'id_number' => '999988887777',
            'avatar' => UploadedFile::fake()->image('a.jpg'), 'id_front' => UploadedFile::fake()->image('f.jpg'), 'selfie' => UploadedFile::fake()->image('s.jpg'),
        ])->assertSessionHas('success');
        $this->assertSame('pending', $u->walkerProfile->fresh()->kyc_status);

        $this->actingAs($this->admin());
        $this->get(route('admin.walkers.show', $u))->assertOk()->assertSee('Approve walker');
        $this->get(route('admin.walkers.doc', [$u, 'selfie']))->assertOk();
        $this->post(route('admin.walkers.kyc', $u), ['decision' => 'approved'])->assertSessionHas('success');
        $this->assertSame('approved', $u->walkerProfile->fresh()->kyc_status);
        $this->actingAs($u->fresh())->get('/walker')->assertOk();
    }

    public function test_admin_pages_and_crud(): void
    {
        $this->makePaidBooking();
        $this->actingAs($this->admin());
        foreach (['/admin', '/admin/bookings', '/admin/owners', '/admin/walkers', '/admin/areas', '/admin/pet-types', '/admin/surge', '/admin/reports', '/admin/account', '/notifications', '/admin/bookings?status=searching&q=Priya'] as $u) {
            $this->get($u)->assertOk();
        }
        foreach (array_keys(\App\Services\Settings::GROUPS) as $g) $this->get('/admin/settings/'.$g)->assertOk();
        $this->get(route('admin.owners.show', $this->owner()))->assertOk();
        $this->get('/admin/reports/export')->assertOk();

        $this->post('/admin/areas', ['name' => 'Powai', 'city' => 'Mumbai', 'radius_km' => 4, 'hourly_rate' => 349, 'is_active' => 1])->assertSessionHas('success');
        $this->post('/admin/pet-types', ['name' => 'Parrot', 'emoji' => '🦜', 'extra_per_hour' => 20])->assertSessionHas('success');
        $this->post('/admin/surge', ['name' => 'Weekend', 'multiplier' => 1.3, 'days' => [0, 6], 'start_time' => '17:00', 'end_time' => '20:00', 'is_active' => 1])->assertSessionHas('success');
        $this->assertSame([0, 6], SurgeRule::where('name', 'Weekend')->first()->days);

        $this->post('/admin/settings/cashfree', ['cashfree_mode' => 'sandbox', 'cashfree_app_id' => '••••••••_APP', 'cashfree_secret_key' => 'NEW_SECRET'])->assertSessionHas('success');
        $this->assertSame('TEST_APP', \App\Services\Settings::get('cashfree_app_id')); // masked value is ignored
        $this->assertSame('NEW_SECRET', \App\Services\Settings::get('cashfree_secret_key'));
        $this->assertNotSame('NEW_SECRET', Setting::where('key', 'cashfree_secret_key')->value('value')); // stored encrypted

        $o = $this->owner();
        $this->post(route('admin.users.ban', $o), ['reason' => 'spam'])->assertSessionHas('success');
        $this->assertTrue($o->fresh()->isBanned());
    }

    public function test_admin_cancel_with_partial_refund(): void
    {
        $b = $this->makePaidBooking();
        $this->actingAs($this->admin())->post(route('admin.bookings.cancel', $b), ['reason' => 'Rain', 'refund' => 100])->assertSessionHas('success');
        $this->assertEquals(100, $b->payments()->first()->meta['refund_amount']);
    }

    public function test_api_flow(): void
    {
        $this->postJson('/api/v1/auth/otp', ['phone' => '9000000001', 'role' => 'owner'])->assertOk();
        $token = $this->postJson('/api/v1/auth/verify', ['phone' => '9000000001', 'otp' => '123456', 'role' => 'owner', 'device' => 'test'])->assertOk()->json('token');
        $h = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonPath('user.role', 'owner');
        $this->getJson('/api/v1/config', $h)->assertOk();
        $this->getJson('/api/v1/owner/pets', $h)->assertOk()->assertJsonCount(1, 'data');
        $pet = $this->owner()->pets()->first();
        $this->postJson('/api/v1/owner/quote', ['pet_id' => $pet->id, 'area_id' => Area::first()->id, 'type' => 'instant', 'hours' => 1], $h)->assertOk();
        $id = $this->postJson('/api/v1/owner/bookings', ['pet_id' => $pet->id, 'area_id' => Area::first()->id, 'type' => 'instant', 'hours' => 1, 'address' => 'Somewhere 1'], $h)->assertOk()->json('booking.code');
        $this->postJson("/api/v1/owner/bookings/$id/pay", [], $h)->assertOk()->assertJsonPath('payment_session_id', 'session_abc');
        $this->postJson("/api/v1/owner/bookings/$id/verify-payment", [], $h)->assertOk()->assertJsonPath('booking.status', 'searching')->assertJsonPath('booking.search.eta_minutes', 5);

        $wt = $this->postJson('/api/v1/auth/verify', ['phone' => '9000000002', 'otp' => '123456', 'role' => 'walker'])->json('token');
        // OTP must be requested first
        $this->assertNull($wt);
        $this->postJson('/api/v1/auth/otp', ['phone' => '9000000002', 'role' => 'walker'])->assertOk();
        $wt = $this->postJson('/api/v1/auth/verify', ['phone' => '9000000002', 'otp' => '123456', 'role' => 'walker'])->json('token');
        $wh = ['Authorization' => 'Bearer '.$wt];
        $this->app['auth']->forgetGuards(); // tests reuse one app instance

        $this->getJson('/api/v1/walker/requests', $wh)->assertOk()->assertJsonCount(1, 'data');
        $this->postJson("/api/v1/walker/jobs/$id/accept", [], $wh)->assertOk();
        $this->getJson('/api/v1/owner/pets', $wh)->assertStatus(403);
        $this->app['auth']->forgetGuards();
        $this->getJson("/api/v1/owner/bookings/$id", $h)->assertOk()->assertJsonPath('booking.status', 'accepted');
    }

    protected function makePaidBooking(): Booking
    {
        $owner = $this->owner();
        $b = \App\Services\BookingService::create($owner, ['pet_id' => $owner->pets()->first()->id, 'area_id' => Area::first()->id, 'type' => 'instant', 'hours' => 1, 'address' => 'Test address 1']);
        \App\Services\Cashfree::createOrder($b, 'https://example.com');
        \App\Services\BookingService::markPaid($b);
        return $b->fresh();
    }

    public function test_api_walker_kyc_submission(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->postJson('/api/v1/auth/otp', ['phone' => '9333333333', 'role' => 'walker'])->assertOk();
        $t = $this->postJson('/api/v1/auth/verify', ['phone' => '9333333333', 'otp' => '123456', 'role' => 'walker', 'name' => 'App Walker'])->assertOk()->assertJsonPath('kyc_status', 'incomplete')->json('token');
        $h = ['Authorization' => 'Bearer '.$t, 'Accept' => 'application/json'];
        $this->getJson('/api/v1/walker/requests', $h)->assertStatus(403);
        $this->post('/api/v1/walker/profile', ['name' => 'App Walker'], $h)->assertStatus(422);
        $this->post('/api/v1/walker/profile', [
            'name' => 'App Walker', 'bio' => 'Hi', 'experience_years' => 1, 'dob' => '1990-01-01', 'address' => 'Pune',
            'areas' => [Area::first()->id], 'pet_types' => [PetType::first()->id], 'id_type' => 'pan', 'id_number' => 'ABCDE1234F',
            'avatar' => UploadedFile::fake()->image('a.jpg'), 'id_front' => UploadedFile::fake()->image('f.jpg'), 'selfie' => UploadedFile::fake()->image('s.jpg'),
        ], $h)->assertOk()->assertJsonPath('result', 'submitted')->assertJsonPath('profile.kyc_status', 'pending');
    }

    public function test_vaccine_certificate_is_mandatory_for_pets(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = $this->owner();
        $dog = PetType::first()->id;
        $this->actingAs($owner);

        // Web: no certificate -> rejected
        $this->post(route('owner.pets.store'), ['name' => 'Kiwi', 'pet_type_id' => $dog, 'size' => 'small'])->assertSessionHasErrors('vaccine_certificate');
        $this->post(route('owner.pets.store'), ['name' => 'Kiwi', 'pet_type_id' => $dog, 'size' => 'small', 'vaccine_certificate' => UploadedFile::fake()->create('v.exe', 10)])->assertSessionHasErrors('vaccine_certificate');
        // Web: with certificate -> saved privately
        $this->post(route('owner.pets.store'), ['name' => 'Kiwi', 'pet_type_id' => $dog, 'size' => 'small', 'vaccine_certificate' => UploadedFile::fake()->create('v.pdf', 100, 'application/pdf')])->assertRedirect(route('owner.pets'));
        $kiwi = $owner->pets()->where('name', 'Kiwi')->first();
        $this->assertTrue($kiwi->hasVaccine());
        $this->assertStringStartsWith('vaccines/', $kiwi->vaccine_certificate);
        // Editing without re-uploading is fine
        $this->post(route('owner.pets.update', $kiwi), ['name' => 'Kiwi 2', 'pet_type_id' => $dog, 'size' => 'small', 'age_months' => 8])->assertRedirect(route('owner.pets'));
        $this->assertSame('8 months', $kiwi->fresh()->ageLabel());
        $this->get('/app/pets')->assertSee('8 months');
        $this->post(route('owner.pets.update', $kiwi), ['name' => 'Kiwi 2', 'pet_type_id' => $dog, 'size' => 'small', 'age' => 2, 'age_months' => 3])->assertRedirect(route('owner.pets'));
        $this->assertSame('2 years 3 months', $kiwi->fresh()->ageLabel());
        $this->get('/app')->assertSee('2 years 3 months');
        $this->post(route('owner.pets.update', $kiwi), ['name' => 'Kiwi 2', 'pet_type_id' => $dog, 'size' => 'small', 'age_months' => 12])->assertSessionHasErrors('age_months');
        $this->get(route('owner.pets.vaccine', $kiwi))->assertOk();
        $this->get(route('owner.pets.edit', $kiwi))->assertOk()->assertSee('Certificate uploaded');

        // Older pet without certificate cannot be booked
        $old = $owner->pets()->create(['name' => 'Old', 'pet_type_id' => $dog, 'size' => 'large']);
        $this->postJson('/app/book', ['pet_id' => $old->id, 'area_id' => Area::first()->id, 'type' => 'instant', 'hours' => 2, 'address' => '12 Park Lane'])->assertStatus(422)->assertJsonFragment(['message' => "Please upload Old's vaccination certificate before booking (Pets → Edit)."]);
        $this->get('/app/pets')->assertOk()->assertSee('Upload vaccine certificate');

        // API
        $this->app['auth']->forgetGuards();
        $token = $owner->createToken('t')->plainTextToken;
        $h = ['Authorization' => 'Bearer '.$token];
        $this->postJson('/api/v1/owner/pets', ['name' => 'Momo', 'pet_type_id' => $dog, 'size' => 'small'], $h)->assertStatus(422)->assertJsonValidationErrors('vaccine_certificate');
        $this->post('/api/v1/owner/pets', ['name' => 'Momo', 'pet_type_id' => $dog, 'size' => 'small', 'vaccine_certificate' => UploadedFile::fake()->image('v.jpg')], $h + ['Accept' => 'application/json'])->assertOk()->assertJsonPath('pet.has_vaccine_certificate', true);
        $this->postJson('/api/v1/owner/pets/'.$kiwi->id, ['name' => 'Kiwi', 'pet_type_id' => $dog, 'size' => 'small', 'age' => 1, 'age_months' => 0], $h)->assertOk()->assertJsonPath('pet.age_label', '1 year');

        // Admin can view it; another owner cannot
        $this->app['auth']->forgetGuards();
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get(route('admin.pets.vaccine', $kiwi))->assertOk();
        $this->get(route('admin.owners.show', $owner))->assertOk()->assertSee('Vaccine cert');
        $this->get('/admin')->assertOk()->assertDontSee('database update');
        $this->get(route('admin.system'))->assertOk()->assertSee('Database is up to date')->assertSee('cron-job.org');
        $this->get('/cron/wrong-token')->assertNotFound();
        $this->get(\App\Http\Controllers\CronController::url())->assertOk()->assertSee('OK');
        $this->assertNotNull(cache('pwc_cron_at'));
        $this->post(route('admin.system.update'))->assertRedirect();
    }

    public function test_cashfree_amount_is_sent_with_two_decimals(): void
    {
        ini_set('serialize_precision', '17'); // what some shared hosts ship
        $this->assertSame('{"a":116.82}', json_encode(['a' => \App\Services\Cashfree::amount(116.82)]));
        $this->assertSame(116.8, \App\Services\Cashfree::amount('116.8000001'));
    }

    public function test_live_tracking_records_route_and_owner_sees_it(): void
    {
        $b = $this->makePaidBooking();
        $walker = $this->walker();
        $b->update(['walker_id' => $walker->id, 'status' => 'ongoing', 'started_at' => now()->subMinutes(10)]);
        $t = now()->subMinutes(5)->getTimestampMs();

        // Walker (website) sends a batch: 3 real moves, 1 GPS jump, 1 fuzzy fix
        $this->actingAs($walker)->postJson(route('walker.location'), ['points' => [
            ['lat' => 19.1000, 'lng' => 72.8000, 'accuracy' => 10, 'at' => $t],
            ['lat' => 19.1005, 'lng' => 72.8000, 'accuracy' => 10, 'at' => $t + 30000],
            ['lat' => 19.2000, 'lng' => 72.9000, 'accuracy' => 10, 'at' => $t + 35000],   // 15 km in 5 s: ignored
            ['lat' => 19.1010, 'lng' => 72.8000, 'accuracy' => 500, 'at' => $t + 60000],  // fuzzy: ignored
            ['lat' => 19.1010, 'lng' => 72.8000, 'accuracy' => 12, 'at' => $t + 90000],
        ]])->assertOk()->assertJsonPath('stored', 3);
        $this->assertEqualsWithDelta(111, $b->fresh()->distance_m, 3);

        // Owner polls the live endpoint (website)
        $this->app['auth']->forgetGuards();
        $owner = $this->owner();
        $r = $this->actingAs($owner)->getJson(route('owner.bookings.live', $b))->assertOk()->assertJsonPath('status', 'ongoing')->assertJsonCount(3, 'points')->json();
        $this->assertEquals(19.101, $r['walker']['lat']);
        $this->getJson(route('owner.bookings.live', $b).'?after='.$r['last_id'])->assertOk()->assertJsonCount(0, 'points');
        $this->get(route('owner.bookings.show', $b))->assertOk();

        // App: single fix + owner live endpoint via API
        $this->app['auth']->forgetGuards();
        $wh = ['Authorization' => 'Bearer '.$walker->createToken('w')->plainTextToken];
        $this->postJson('/api/v1/walker/location', ['lat' => 19.1020, 'lng' => 72.8000, 'accuracy' => 5], $wh)->assertOk()->assertJsonPath('stored', 1);
        $this->app['auth']->forgetGuards();
        $oh = ['Authorization' => 'Bearer '.$owner->createToken('o')->plainTextToken];
        $this->getJson("/api/v1/owner/bookings/{$b->code}/live", $oh)->assertOk()->assertJsonCount(4, 'points')->assertJsonPath('poll_seconds', 5);
        $this->getJson("/api/v1/owner/bookings/{$b->code}", $oh)->assertOk()->assertJsonPath('booking.distance_km', 0.22);

        // Admin live walkers map
        $this->app['auth']->forgetGuards();
        $walker->walkerProfile->update(['is_online' => true]);
        $this->actingAs($this->admin())->get(route('admin.walkers.live'))->assertOk()->assertSee('Live walkers');
        $live = $this->getJson(route('admin.walkers.live'))->assertOk()->json();
        $this->assertSame(1, $live['counts']['walking']);
        $this->assertSame($b->code, collect($live['walkers'])->firstWhere('id', $walker->id)['booking']['code']);
        $this->get('/admin')->assertOk()->assertSee('See live map');

        // Admin sees the route summary
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin())->get(route('admin.bookings.show', $b))->assertOk()->assertSee('Walked 0.22 km');
    }
}
