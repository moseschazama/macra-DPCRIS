<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentPortalController extends Controller
{
    public function home(Request $request): View
    {
        $user = $request->user();
        $agent = $user->agent()->with(['operator', 'branch'])->first();

        abort_if($agent === null, 403, 'No field agent profile is linked to your account.');
        abort_unless($agent->status === 'active', 403, 'Your field agent profile is not active.');

        $user->tokens()->where('name', 'agent-pwa')->delete();
        $token = $user->createToken('agent-pwa', ['agent'], now()->addDays(7))->plainTextToken;

        return view('agent.home', [
            'agent' => $agent,
            'token' => $token,
        ]);
    }
}
