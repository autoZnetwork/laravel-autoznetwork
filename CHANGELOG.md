# Changelog

All notable changes to `autoznetwork/laravel-autoznetwork` are documented here.

## 1.0.0

The Laravel layer of `autoznetwork/autoznetwork-php-sdk` 1.2.0, moved into its own package. The SDK
(2.0 and up) is now a plain PHP client that depends on Saloon only, and this package requires it.

### Moved here, class names unchanged

- `Autoznetwork\AutozNetwork\Laravel\AutozNetworkServiceProvider` and `config/autoznetwork.php`
  (publish tag `autoznetwork-config`).
- `Autoznetwork\AutozNetwork\Laravel\AutozNetworkFactory`.
- `Autoznetwork\AutozNetwork\Laravel\Facades\AutozNetwork`.
- `Autoznetwork\AutozNetwork\Laravel\Casts\UserTokenCast`.
- `Autoznetwork\AutozNetwork\Laravel\UserTokens`.

### Upgrading an application from the SDK's built-in layer

Replace `autoznetwork/autoznetwork-php-sdk` in `composer.json` with
`autoznetwork/laravel-autoznetwork:^1.0` (it brings SDK 2.x with it), and add this repository next
to the SDK's under `repositories`. No code changes.
