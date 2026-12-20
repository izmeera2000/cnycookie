<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PusherBeams;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BeamsAuthController extends Controller
{
    public function __invoke(Request $request, PusherBeams $beams): JsonResponse
    {
        $userId = (string) $request->user()->getAuthIdentifier();
        $requestedUserId = $request->query('user_id');

        abort_unless(is_string($requestedUserId) && hash_equals($userId, $requestedUserId), 401);
        abort_unless($beams->isConfigured(), 503, 'Pusher Beams is not configured.');

        return response()->json($beams->generateToken($userId));
    }
}
