<?php
namespace App\Http\Controllers\Operation;

use App\Domain\Operations\Audit;
use App\Models\Screen;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Screen management for owners/support (MASTER_SPEC §20: operators do not see technical pages).
 * The device token is shown exactly once, right after it is generated; only its SHA-256 is stored.
 */
class ScreenController
{
    public function index(): View
    {
        return view('operation.screens', ['screens' => Screen::orderBy('name')->get()]);
    }

    public function show(Screen $screen): View
    {
        return view('operation.screen', ['screen' => $screen]);
    }

    public function store(Request $request, Audit $audit): RedirectResponse
    {
        $data = $request->validate(['name' => 'required|string|max:120'], ['name.required' => 'Dê um nome ao ecrã, por exemplo «Sala principal».']);
        $token = bin2hex(random_bytes(32));
        $screen = Screen::create([
            'device_id' => (string) Str::uuid(),
            'name' => $data['name'],
            'token_hash' => hash('sha256', $token),
            'enabled' => true,
        ]);
        $audit->write('screen.created', $screen, ['name' => $screen->name], $request);
        return redirect()->route('operation.screens.show', $screen)->with('device_config', $this->deviceConfig($screen, $token));
    }

    public function rotate(Request $request, Screen $screen, Audit $audit): RedirectResponse
    {
        $token = bin2hex(random_bytes(32));
        $screen->update(['token_hash' => hash('sha256', $token), 'enabled' => true]);
        $audit->write('screen.token_rotated', $screen, [], $request);
        return redirect()->route('operation.screens.show', $screen)->with('device_config', $this->deviceConfig($screen, $token));
    }

    public function toggle(Request $request, Screen $screen, Audit $audit): RedirectResponse
    {
        $screen->update(['enabled' => !$screen->enabled]);
        $audit->write($screen->enabled ? 'screen.enabled' : 'screen.disabled', $screen, [], $request);
        return back()->with('status', $screen->enabled ? 'Ecrã ativado.' : 'Ecrã desativado. Deixa de receber conteúdo e o token deixa de funcionar.');
    }

    private function deviceConfig(Screen $screen, string $token): string
    {
        return json_encode([
            'server_url' => rtrim((string) config('app.url'), '/'),
            'device_id' => $screen->device_id,
            'device_token' => $token,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
}
