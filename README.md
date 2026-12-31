# autoZnetwork for Laravel

Laravel integration for the [autoZnetwork PHP SDK](https://github.com/autoZnetwork/autoznetwork-php-sdk):
the service provider, config, facade, and storage and renewal of a signed-in user's OAuth tokens.

The SDK itself is a plain PHP client that depends on Saloon only. Everything that needs Laravel lives
here.

## Installation

Neither package is on Packagist. Add both repositories, then require this one; it brings the SDK:

```json
{
    "repositories": [
        { "type": "vcs", "url": "git@github.com:autoznetwork/laravel-autoznetwork.git" },
        { "type": "vcs", "url": "git@github.com:autoznetwork/autoznetwork-php-sdk.git" }
    ]
}
```

```bash
composer require autoznetwork/laravel-autoznetwork:^1.0
```

Requires PHP 8.3+ and Laravel 11, 12 or 13. The service provider and the `AutozNetwork` facade are
discovered automatically.

Coming from SDK 1.x, where this code lived under the SDK's `src/Laravel`: the class names are the same
(`Autoznetwork\AutozNetwork\Laravel\*`), so swap the requirement and change no code.

## Configuration

| Env | Config key | Purpose |
|---|---|---|
| `AUTOZNETWORK_API_URL` | `autoznetwork.api_url` | Defaults to `https://api.autoznetwork.com/v1` |
| `AUTOZNETWORK_API_TOKEN` | `autoznetwork.api_token` | The application's own API token |
| `AUTOZNETWORK_API_SECRET` | `autoznetwork.api_secret` | Webhook signing secret shared with the hub |
| `AUTOZNETWORK_AUTH_URL` | `autoznetwork.auth_url` | Defaults to `https://autoznetwork.com` |
| `AUTOZNETWORK_CLIENT_ID` / `_CLIENT_SECRET` / `_REDIRECT_URL` | `autoznetwork.client_*`, `redirect_url` | OAuth application |
| `AUTOZNETWORK_CONNECT_TIMEOUT` / `AUTOZNETWORK_TIMEOUT` | `autoznetwork.timeout.*` | Seconds, default 5 / 30 |

```bash
php artisan vendor:publish --tag=autoznetwork-config
```

## Calling the API

Inject the client or use the facade. Both build a fresh client on every resolve, authenticated with
the application token:

```php
use Autoznetwork\AutozNetwork\AutozNetwork;

final class FindVehicle
{
    public function __construct(private AutozNetwork $autozNetwork) {}

    public function handle(int $organizationId, ?string $stock, ?string $vin): ?array
    {
        return $this->autozNetwork->withOrganization($organizationId)->inventory()->findByStockOrVin($stock, $vin);
    }
}
```

```php
use Autoznetwork\AutozNetwork\Laravel\Facades\AutozNetwork;

AutozNetwork::withOrganization($organizationId)->locations()->all();
```

## Calling the API as the signed-in user

Register an authenticator resolver once; it runs every time a client is built, so each request gets
the right token under Octane. Return the user's stored OAuth token, or fall back to the application
token.

Store the token on the user with `UserTokenCast`: it encrypts the column and never serializes, so the
tokens cannot reach a page's props or an API response. Rows written as plain JSON before are still
read, and are encrypted the next time they are saved.

```php
use Autoznetwork\AutozNetwork\Laravel\Casts\UserTokenCast;

protected function casts(): array
{
    return ['autoznetwork_auth' => UserTokenCast::class];
}
```

`UserTokens` gives a valid token for a user. It renews a token that is about to expire under a cache
lock (autoZnetwork rotates the refresh token on every use, so two requests must not both spend it)
and saves the new pair without model events:

```php
use Autoznetwork\AutozNetwork\Laravel\AutozNetworkFactory;
use Autoznetwork\AutozNetwork\Laravel\UserTokens;
use Saloon\Contracts\Authenticator;

public function boot(AutozNetworkFactory $factory, UserTokens $tokens): void
{
    $factory->resolveAuthenticatorUsing(function () use ($factory, $tokens): Authenticator {
        $user = auth()->user();

        return $user === null || $user->isGlobalAdmin()
            ? $factory->adminAuthenticator()
            : $tokens->for($user);
    });
}
```

When the user has no token, or autoZnetwork rejects the refresh token (revoked, expired, already
used), `UserTokens` throws `Autoznetwork\AutozNetwork\Exceptions\AuthenticatorMissing`. In the second
case it clears the stored token first, so render that exception once as "sign in through autoZnetwork
again". A network failure or a 5xx from autoZnetwork clears nothing and is rethrown.
`$tokens->refresh($user)` renews now, for an API call answered 401 because the access token was
revoked early.

`$factory->asAdmin()` always uses the application token; `$factory->withAuthenticator($x)` builds a
client for any authenticator. `AutozNetworkAuth` is bound in the container from the same config.

autoZnetwork issues 30-day access tokens and 180-day refresh tokens, so an application that calls the
API as the signed-in user renews about monthly.

## Testing

`MockClient::global([...])` from Saloon intercepts clients resolved from the container.

```bash
composer test
composer lint
```
