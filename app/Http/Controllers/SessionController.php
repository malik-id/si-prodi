<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SessionController extends Controller
{
    public function show(Request $request): Response
    {
        $this->requireLocalPilot();

        if ($request->user() instanceof User && $request->user()->canUseWorkspace()) {
            return redirect()->route('workspace.index');
        }

        return response()->view('auth.login')->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireLocalPilot();

        if ($request->user() instanceof User && $request->user()->canUseWorkspace()) {
            return redirect()->route('workspace.index');
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'password' => ['required', 'string', 'max:72'],
        ]);
        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['email' => 'Kredensial atau akses ruang kerja tidak valid.']);
        }

        $email = Str::lower(trim($data['email']));
        $ipKey = 'siprodi:login:ip:'.hash('sha256', (string) $request->ip());
        $accountKey = 'siprodi:login:account:'.hash('sha256', $email);

        if (RateLimiter::tooManyAttempts($ipKey, 30) || RateLimiter::tooManyAttempts($accountKey, 5)) {
            throw ValidationException::withMessages(['email' => 'Terlalu banyak percobaan masuk. Coba kembali setelah satu menit.']);
        }

        RateLimiter::hit($ipKey, 60);
        RateLimiter::hit($accountKey, 60);

        // Login and workspace share the same active-mandate/environment gate.
        // attemptWhen checks the password through Laravel's session guard.
        $success = Auth::guard('web')->attemptWhen(
            ['email' => $email, 'password' => $data['password']],
            fn (User $user): bool => $user->canUseWorkspace(),
        );

        if (! $success) {
            throw ValidationException::withMessages(['email' => 'Kredensial atau akses ruang kerja tidak valid.']);
        }

        RateLimiter::clear($accountKey);
        $request->session()->regenerate();
        $request->session()->forget(['siprodi.assignment_id', 'siprodi.unit_period_id', 'url.intended']);

        return redirect()->route('workspace.index');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->header('Cache-Control', 'private, no-store');
    }

    private function requireLocalPilot(): void
    {
        abort_unless(app()->environment(['local', 'testing']) && config('siprodi.bootstrap_panel_enabled') === true, 403);
    }
}
