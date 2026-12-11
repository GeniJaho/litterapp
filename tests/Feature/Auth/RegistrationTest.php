<?php

use App\Providers\RouteServiceProvider;
use GuzzleHttp\Promise\PromiseInterface;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Laravel\Fortify\Features;
use Laravel\Jetstream\Jetstream;

test('registration screen can be rendered', function (): void {
    $response = $this->get('/register');

    $response->assertStatus(200);
})->skip(fn (): bool => ! Features::enabled(Features::registration()), 'Registration support is not enabled.');

test('registration screen cannot be rendered if support is disabled', function (): void {
    $response = $this->get('/register');

    $response->assertStatus(404);
})->skip(fn () => Features::enabled(Features::registration()), 'Registration support is enabled.');

test('new users can register', function (): void {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
})->skip(fn (): bool => ! Features::enabled(Features::registration()), 'Registration support is not enabled.');

test('registration screen passes the turnstile site key when turnstile is configured', function (): void {
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);

    $response = $this->get('/register');

    $response->assertInertia(fn (AssertableInertia $page): AssertableJson => $page
        ->component('Auth/Register')
        ->where('turnstileSiteKey', 'site-key'));
});

test('registration screen leaves turnstile out while a key is missing', function (?string $siteKey, ?string $secretKey): void {
    config(['services.turnstile.site_key' => $siteKey, 'services.turnstile.secret_key' => $secretKey]);

    $response = $this->get('/register');

    $response->assertInertia(fn (AssertableInertia $page): AssertableJson => $page
        ->component('Auth/Register')
        ->where('turnstileSiteKey', null));
})->with([
    'no keys' => [null, null],
    'only the site key' => ['site-key', null],
    'only the secret key' => [null, 'secret-key'],
]);

test('registration does not ask for a turnstile token while a key is missing', function (?string $siteKey, ?string $secretKey): void {
    Http::preventStrayRequests();
    config(['services.turnstile.site_key' => $siteKey, 'services.turnstile.secret_key' => $secretKey]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
})->with([
    'only the site key' => ['site-key', null],
    'only the secret key' => [null, 'secret-key'],
]);

test('registration requires a turnstile token when turnstile is configured', function (): void {
    Http::preventStrayRequests();
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
    ]);

    $response->assertSessionHasErrors(['turnstile_token' => 'Please complete the security check.']);
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
});

test('registration fails when cloudflare does not accept the turnstile token', function (Closure $cloudflareResponse): void {
    Http::preventStrayRequests();
    Http::fake(['https://challenges.cloudflare.com/turnstile/v0/siteverify' => $cloudflareResponse()]);
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        'turnstile_token' => 'bot-token',
    ]);

    $response->assertSessionHasErrors(['turnstile_token' => 'The security check failed. Please try again.']);
    $this->assertGuest();
    $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
})->with([
    'token rejected' => [fn (): PromiseInterface => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']])],
    'cloudflare unreachable' => [fn (): Closure => Http::failedConnection()],
]);

test('new users can register with a turnstile token that cloudflare accepts', function (): void {
    Http::preventStrayRequests();
    Http::fake(['https://challenges.cloudflare.com/turnstile/v0/siteverify' => Http::response(['success' => true])]);
    config(['services.turnstile.site_key' => 'site-key', 'services.turnstile.secret_key' => 'secret-key']);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => Jetstream::hasTermsAndPrivacyPolicyFeature(),
        'turnstile_token' => 'human-token',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(RouteServiceProvider::HOME);
    Http::assertSent(fn (Request $request): bool => $request['secret'] === 'secret-key' && $request['response'] === 'human-token');
});
