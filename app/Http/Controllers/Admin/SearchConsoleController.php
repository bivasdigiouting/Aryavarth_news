<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\Setting;
use App\Support\GoogleSearchConsoleClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class SearchConsoleController extends Controller
{
    public function connect(Request $request, GoogleSearchConsoleClient $client): RedirectResponse
    {
        $this->authorizeSettingsManagement();

        if (! $client->isConfigured()) {
            return redirect()
                ->route('admin.settings.edit')
                ->withErrors(['search_console' => 'Save a Google client ID, client secret, and Search Console property before connecting.']);
        }

        $state = bin2hex(random_bytes(32));
        $request->session()->put('search_console.oauth_state', $state);

        return redirect()->away($client->authorizationUrl($state));
    }

    public function callback(Request $request, GoogleSearchConsoleClient $client): RedirectResponse
    {
        $this->authorizeSettingsManagement();

        $expectedState = $request->session()->pull('search_console.oauth_state');
        $receivedState = $request->query('state');

        abort_unless(
            is_string($expectedState)
                && is_string($receivedState)
                && hash_equals($expectedState, $receivedState),
            403,
        );

        if ($request->query('error') !== null) {
            return redirect()
                ->route('admin.settings.edit')
                ->withErrors(['search_console' => 'Google authorization was not completed.']);
        }

        $code = $request->query('code');

        if (! is_string($code) || $code === '') {
            return redirect()
                ->route('admin.settings.edit')
                ->withErrors(['search_console' => 'Google did not return an authorization code.']);
        }

        try {
            $tokens = $client->exchangeAuthorizationCode($code);
            $refreshToken = $tokens['refresh_token'] ?? Setting::get('search_console.refresh_token');

            if (! is_string($refreshToken) || $refreshToken === '') {
                throw new RuntimeException('Google did not provide a refresh token. Reconnect and grant offline access.');
            }
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            report($exception);

            return redirect()
                ->route('admin.settings.edit')
                ->withErrors(['search_console' => 'Google authorization failed. Check the client credentials and application logs.']);
        }

        Setting::set(
            'search_console.refresh_token',
            $refreshToken,
            'search_console',
            'encrypted',
            'Encrypted Google Search Console refresh token.',
        );

        return redirect()
            ->route('admin.settings.edit')
            ->with('status', 'Google Search Console connected.');
    }

    private function authorizeSettingsManagement(): void
    {
        $admin = Auth::guard('admin')->user();
        abort_unless($admin instanceof Admin && $admin->hasPermission('settings.manage'), 403);
    }
}
