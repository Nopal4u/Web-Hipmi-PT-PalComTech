<?php

use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Middleware\TrustProxies;

function configureTrustedProxies(?string $value): void
{
    if ($value === null) {
        putenv('TRUSTED_PROXIES');
        unset($_ENV['TRUSTED_PROXIES'], $_SERVER['TRUSTED_PROXIES']);
    } else {
        putenv('TRUSTED_PROXIES='.$value);
        $_ENV['TRUSTED_PROXIES'] = $value;
        $_SERVER['TRUSTED_PROXIES'] = $value;
    }

    config(['trustedproxy.proxies' => $value ?? '']);

    TrustProxies::flushState();
    app()->forgetInstance(HttpKernel::class);
    app(HttpKernel::class);
}

function trustedProxiesFor(?string $configured): mixed
{
    configureTrustedProxies($configured);

    return (new ReflectionProperty(TrustProxies::class, 'alwaysTrustProxies'))->getValue();
}

afterEach(function () {
    configureTrustedProxies(null);
});

test('tanpa konfigurasi tidak ada proxy yang dipercaya', function () {
    expect(trustedProxiesFor(null))->toBeNull();
});

test('nilai * mempercayai semua proxy', function () {
    expect(trustedProxiesFor('*'))->toBe('*');
});

test('daftar alamat IP dipecah menjadi array', function () {
    expect(trustedProxiesFor('10.0.0.5, 10.0.0.6'))->toBe(['10.0.0.5', '10.0.0.6']);
});

test('proxy tepercaya dibaca dari config yang bisa di-cache', function () {
    config(['trustedproxy.proxies' => '10.0.0.9']);

    expect(App\Support\TrustedProxy::configured())->toBe(['10.0.0.9']);
});
