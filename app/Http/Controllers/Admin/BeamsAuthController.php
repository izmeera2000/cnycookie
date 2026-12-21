<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PusherBeams;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class BeamsAuthController extends Controller
{
    public function __invoke(Request $request, PusherBeams $beams): JsonResponse
    {
        $userId = (string) $request->user()->getAuthIdentifier();
        $requestedUserId = $request->query('user_id');

        abort_unless(is_string($requestedUserId) && hash_equals($userId, $requestedUserId), 401);
        abort_unless($beams->isConfigured(), 503, 'Pusher Beams is not configured.');

        try {
            return response()->json($beams->generateToken($userId));
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => 'Unable to create the Pusher Beams authentication token.',
            ], 502);
        }
    }
}
