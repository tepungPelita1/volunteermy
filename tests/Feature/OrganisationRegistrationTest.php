<?php

use App\Models\Organisation;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');
    $this->admin = User::factory()->create(['role' => 'admin']);
});

function orgForm(array $changes = []): array
{
    return array_merge([
        'name' => 'Kelab Contoh',
        'registration_type' => 'ros',
        'registration_no' => 'ppm-001 ',
        'certificate' => UploadedFile::fake()->create('sijil.pdf', 100, 'application/pdf'),
        'phone' => '03-1234 5678',
        'contact_name' => 'Aina',
        'email' => 'aina@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ], $changes);
}

function makeOrg(string $status = 'pending', string $number = 'PPM-900'): Organisation
{
    Storage::disk('local')->put("certificates/{$number}.pdf", 'file');

    return User::factory()->create(['role' => 'organisation'])->organisation()->create([
        'name' => 'Yayasan Contoh', 'registration_type' => 'ros', 'registration_no' => $number,
        'certificate_path' => "certificates/{$number}.pdf", 'phone' => '03-1', 'status' => $status,
        'rejection_reason' => $status === 'rejected' ? 'Blurry certificate' : null,
    ]);
}

test('organisation signs up as pending with a private certificate', function () {
    $this->get('/register/organisation')->assertOk();
    $this->post('/register/organisation', orgForm())->assertRedirect(route('org.dashboard'));

    $org = Organisation::sole();
    expect($org->status)->toBe('pending')
        ->and($org->registration_no)->toBe('PPM-001')
        ->and($org->user->role)->toBe('organisation');
    Storage::disk('local')->assertExists($org->certificate_path);

    $this->get('/org')->assertOk()->assertSee('Waiting for review');
});

test('a sign-up cannot approve itself', function () {
    $this->post('/register/organisation', orgForm(['status' => 'approved', 'role' => 'admin']));

    expect(Organisation::sole()->status)->toBe('pending')
        ->and(User::where('email', 'aina@example.com')->sole()->role)->toBe('organisation');
});

test('bad input is refused and no account is made', function (string $field, mixed $value) {
    makeOrg(number: 'PPM-900');

    $this->post('/register/organisation', orgForm([$field => value($value)]))->assertSessionHasErrors($field);
    $this->assertDatabaseMissing('users', ['email' => 'aina@example.com']);
})->with([
    'no certificate' => ['certificate', null],
    'wrong file type' => ['certificate', fn () => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')],
    'file too big' => ['certificate', fn () => UploadedFile::fake()->create('big.pdf', 3000, 'application/pdf')],
    'number already used' => ['registration_no', 'ppm-900'],
    'unknown type' => ['registration_type', 'abc'],
]);

test('organisation logs in to /org and stays out of admin and volunteer pages', function () {
    $user = makeOrg()->user;

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('org.dashboard', absolute: false));
    $this->get('/dashboard')->assertRedirect(route('org.dashboard'));
    $this->get('/admin/organisations')->assertForbidden();
});

test('volunteers and admins cannot open /org', function () {
    $this->actingAs(User::factory()->create(['role' => 'volunteer']))->get('/org')->assertForbidden();
    $this->actingAs($this->admin)->get('/org')->assertForbidden();
});

test('only the admin can open a certificate', function () {
    $org = makeOrg();

    $this->get(route('admin.organisations.certificate', $org))->assertRedirect(route('login'));
    $this->actingAs($org->user)->get(route('admin.organisations.certificate', $org))->assertForbidden();
    $this->actingAs($this->admin)->get(route('admin.organisations.certificate', $org))->assertOk();
});

test('admin approves an organisation', function () {
    $org = makeOrg();

    $this->actingAs($this->admin)->get('/admin/organisations')->assertSee('Yayasan Contoh');
    $this->actingAs($this->admin)->get(route('admin.organisations.show', $org))->assertOk()->assertSee('PPM-900');
    $this->actingAs($this->admin)->patch(route('admin.organisations.status', $org), ['status' => 'approved'])->assertRedirect();

    expect($org->fresh()->status)->toBe('approved');
    $this->actingAs($org->user)->get('/org')->assertSee('Approved');
});

test('admin can search by email inside a tab', function () {
    makeOrg(number: 'PPM-111');
    User::where('id', Organisation::sole()->user_id)->update(['email' => 'alam@example.com']);
    makeOrg(number: 'PPM-222')->update(['name' => 'Kelab Alam']);     // name matches, email does not

    $this->actingAs($this->admin)->get('/admin/organisations?search=alam')
        ->assertOk()->assertSee('PPM-111')->assertDontSee('PPM-222');
});

test('rejecting needs a reason, and the organisation can fix and resend', function () {
    $org = makeOrg();
    $url = route('admin.organisations.status', $org);

    $this->actingAs($this->admin)->patch($url, ['status' => 'rejected'])->assertSessionHasErrors('rejection_reason');
    $this->actingAs($this->admin)->patch($url, ['status' => 'rejected', 'rejection_reason' => 'Blurry certificate']);

    $user = $org->user->fresh();
    $this->actingAs($user)->get('/org')->assertSee('Blurry certificate');
    $this->actingAs($user)->get('/org/edit')->assertOk();

    $old = $org->certificate_path;
    $this->actingAs($user)->put('/org', orgForm(['registration_no' => 'PPM-900']))->assertRedirect(route('org.dashboard'));

    expect($org->fresh()->status)->toBe('pending')->and($org->fresh()->rejection_reason)->toBeNull();
    Storage::disk('local')->assertMissing($old);
    Storage::disk('local')->assertExists($org->fresh()->certificate_path);
});

test('details are locked while pending or approved', function (string $status) {
    $this->actingAs(makeOrg($status)->user);

    $this->get('/org/edit')->assertForbidden();
    $this->put('/org', orgForm())->assertForbidden();
})->with(['pending', 'approved']);

test('deleting the account deletes the certificate', function () {
    $org = makeOrg();
    $org->user->delete();

    Storage::disk('local')->assertMissing($org->certificate_path);
    $this->assertDatabaseCount('organisations', 0);
});
