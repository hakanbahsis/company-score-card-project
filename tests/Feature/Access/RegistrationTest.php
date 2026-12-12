<?php

use App\Modules\Access\Actions\RegisterOwner;
use App\Modules\Access\Enums\Role;
use App\Modules\Access\Livewire\Register;
use App\Modules\Access\Models\User;
use App\Modules\Tenancy\Models\Organization;
use App\Modules\Tenancy\TenantContext;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

function validRegistration(array $overrides = []): array
{
    return array_merge([
        'organizationName' => 'Boreas Mühendislik A.Ş.',
        'name' => 'Selim Boreas',
        'email' => 'selim@boreas.test',
        'password' => 'cok-gizli-parola',
        'password_confirmation' => 'cok-gizli-parola',
    ], $overrides);
}

/** A syntactically valid address (64-character local part, 60-character labels) of exactly $length characters (>= 254). */
function emailOfLength(int $length): string
{
    $domain = str_repeat('b', 60).'.'.str_repeat('c', 60).'.'.str_repeat('d', 60).'.'.str_repeat('e', $length - 253).'.test';

    return str_repeat('a', 64).'@'.$domain;
}

function submitRegistration(array $fields): Testable
{
    $component = Livewire::test(Register::class);
    foreach ($fields as $field => $value) {
        $component->set($field, $value);
    }

    return $component->call('register');
}

it('creates the organization with defaults and its Owner, signed in on the scorecard (AC-1)', function () {
    submitRegistration(validRegistration())
        ->assertHasNoErrors()
        ->assertRedirect(route('scorecard'));

    $organization = Organization::query()->sole();
    expect($organization->name)->toBe('Boreas Mühendislik A.Ş.')
        ->and($organization->currency)->toBe('TRY')
        ->and($organization->fiscal_year_start_month)->toBe(1);

    app(TenantContext::class)->set($organization);
    $user = User::query()->sole();
    expect($user->role)->toBe(Role::Owner)
        ->and($user->organization_id)->toBe($organization->id)
        ->and($user->email)->toBe('selim@boreas.test');

    $this->assertAuthenticatedAs($user);
    $this->get(route('scorecard'))->assertOk()->assertSee('Boreas Mühendislik A.Ş.');
});

it('rejects invalid input field by field and creates nothing (AC-2)', function (array $overrides, string $field, string $message) {
    $fields = validRegistration($overrides);

    submitRegistration($fields)
        ->assertHasErrors([$field])
        ->assertSee($message)
        ->assertSet('organizationName', $fields['organizationName'])
        ->assertSet('name', $fields['name'])
        ->assertSet('email', $fields['email'])
        ->assertSet('password', '')
        ->assertSet('password_confirmation', '')
        ->assertNoRedirect();

    $this->assertDatabaseCount('organizations', 0);
    $this->assertDatabaseCount('users', 0);
    $this->assertGuest();
})->with([
    'empty organization name' => [['organizationName' => ''], 'organizationName', 'kurum adı alanı zorunludur.'],
    'empty name' => [['name' => ''], 'name', 'ad soyad alanı zorunludur.'],
    'empty email' => [['email' => ''], 'email', 'e-posta alanı zorunludur.'],
    'empty password' => [['password' => '', 'password_confirmation' => ''], 'password', 'parola alanı zorunludur.'],
    'invalid email' => [['email' => 'selim-at-boreas'], 'email', 'e-posta geçerli bir e-posta adresi olmalıdır.'],
    '11-character password' => [['password' => '12345678901', 'password_confirmation' => '12345678901'], 'password', 'parola en az 12 karakter olmalıdır.'],
    'mismatched confirmation' => [['password_confirmation' => 'baska-bir-parola'], 'password', 'parola alanı tekrarıyla eşleşmiyor.'],
    '121-character organization name' => [['organizationName' => str_repeat('a', 121)], 'organizationName', 'kurum adı en fazla 120 karakter olabilir.'],
    '121-character name' => [['name' => str_repeat('a', 121)], 'name', 'ad soyad en fazla 120 karakter olabilir.'],
]);

it('accepts a 12-character password, 120-character names and a 254-character email (AC-2 boundaries)', function () {
    expect(strlen(emailOfLength(254)))->toBe(254)
        ->and(strlen(emailOfLength(255)))->toBe(255);

    submitRegistration(validRegistration([
        'organizationName' => str_repeat('k', 120),
        'name' => str_repeat('a', 120),
        'email' => emailOfLength(254),
        'password' => '123456789012',
        'password_confirmation' => '123456789012',
    ]))->assertHasNoErrors()->assertRedirect(route('scorecard'));

    $this->assertDatabaseCount('users', 1);
});

it('rejects a 255-character email by its length limit and creates nothing (R-2 boundary)', function () {
    submitRegistration(validRegistration(['email' => emailOfLength(255)]))
        ->assertHasErrors(['email' => 'max'])
        ->assertNoRedirect();

    $this->assertDatabaseCount('users', 0);
});

it('rejects an email that is already registered, whatever its letter case (AC-3)', function () {
    userIn(Organization::factory()->create(), ['email' => 'hakan@x.test']);

    submitRegistration(validRegistration(['email' => '  Hakan@X.test ']))
        ->assertHasErrors(['email'])
        ->assertSee('Bu e-posta zaten kayıtlı.');

    $this->assertDatabaseCount('organizations', 1);
    $this->assertDatabaseCount('users', 1);
});

it('stores the email trimmed and in lower case (R-2)', function () {
    submitRegistration(validRegistration(['email' => '  Selim@Boreas.TEST ']))->assertHasNoErrors();

    // Compared in PHP, not SQL: the ci collation would match any letter case (VERIFY round 1, L-1).
    expect(DB::table('users')->value('email'))->toBe('selim@boreas.test');
});

it('creates no organization when the user cannot be created (R-1, one unit)', function () {
    userIn(Organization::factory()->create(), ['email' => 'taken@x.test']);

    expect(fn () => app(RegisterOwner::class)->handle('Yeni Kurum', 'Ad Soyad', 'taken@x.test', 'cok-gizli-parola'))
        ->toThrow(QueryException::class);

    $this->assertDatabaseCount('organizations', 1);
});

it('shows the field error, not a server error, when the same email is registered concurrently (L-1)', function () {
    $other = Organization::factory()->create();

    // Simulates the race: after validation passed, another request inserts the same email first.
    Event::listen('eloquent.creating: '.User::class, function () use ($other): void {
        DB::table('users')->insert([
            'organization_id' => $other->id, 'name' => 'Yarışan', 'email' => 'selim@boreas.test',
            'password' => 'x', 'role' => 'owner', 'created_at' => now(), 'updated_at' => now(),
        ]);
    });

    submitRegistration(validRegistration())
        ->assertHasErrors(['email'])
        ->assertSee('Bu e-posta zaten kayıtlı.')
        ->assertSet('password', '')
        ->assertNoRedirect();

    $this->assertDatabaseCount('organizations', 1);
    $this->assertGuest();
});
