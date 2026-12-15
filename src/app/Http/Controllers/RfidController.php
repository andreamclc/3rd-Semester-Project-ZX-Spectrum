<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardScan;
use App\Models\Desk;
use App\Services\RfidSessionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RfidController extends Controller
{
    public function tap (Request $request, RfidSessionService $sessionService):JsonResponse 
    {
        //auth the desk
        $token = $request->bearertoken();

        //check token
        if (! $token) {
            return response() ->json([
                'status' => 'error',
                'message' => 'Missing token',
            ]);
        }


        $desk = Desk::query()
            ->where('api_token', hash('sha256', $token))
            ->first();
        

        if (! $desk) {
            return response() ->json([
                'status' => 'error',
                'message' => 'Invalid desk token',
            ]);
        }

        //validate the uid
        $validated = $request->validate([
            'uid' => [
                'required',
                'string',
                'max:64',
                'regex:/\A[0-9a-fA-F:\s-]+\z/',
            ],
        ]);

        //normalize uid
        $uid = Card::normalizeUid($validated['uid']);

        //the uid should contain complete bytes 
        if (strlen($uid) < 8 || strlen($uid) > 32 || strlen($uid) % 2 !== 0) 
        {
            return response() ->json([
                'status' => 'error',
                'message' => 'Invalid RFID UID',
            ]);
        }

        //look for the card
        $card = Card::query()
            ->where('uid', $uid)
            ->first();

        $recognized = $card !== null && $card->is_active;

        //first scan result
        $initialAction = match (true)
        {
            $card === null => 'unknown_card',
            ! $card -> is_active => 'inactive_card',
            ! $card -> user_id => 'unassigned_card',
            default => null,
        };

        $scan = CardScan::create([
            'card_id' => $card?->id,
            'desk_id' => $desk->id,
            'uid' => $uid,
            'was_recognized' => $recognized,
            'action' => $initialAction,
            'scanned_at' => now(),
        ]);

        //reject cards that cannot identify a user
        if ($initialAction !== null)
        {
            return response()->json([
                'status' => 'rejected',
                'code' => $initialAction,
                'message' => match($initialAction) {
                    'unknown_card' => 'Unknown card.',
                    'inactive_card' => 'This card has been disabled.',
                    'unassigned_card' => 'This card is not assigned to a user.',
                },
            ]);
        }

        //update info
        $card->update([
            'last_used_at' => now(),
        ]);

        //process the service operation
        $result = $sessionService->process($card, $desk);

        //link tge scan to the session
        $scan->update([
            'action' => $result['ok']
                ? $result['action']
                : 'rejected',

            'play_session_id' => $result['session_id'] ?? null,
        ]);

        return response()->json([
            'status' => $result['ok'] ? 'success' : 'rejected',
            'action' => $result['action'] ?? null,
            'session_id' => $result['session_id'] ?? null,
            'message' => $result['message'],
            'ends_at' => $result['ends_at'] ?? null,
            'ended_at' => $result['ended_at'] ?? null,
            'target_height' => $result['target_height'] ?? null,
        ]);
    }

    public function toggle(Request $request, RfidSessionService $service): JsonResponse
    {
        $token = $request->bearerToken();
        $desk = $token ? Desk::where('api_token',hash('sha256', $token))->first() : null;

        if (! $desk)
        {
            return response()->json([
                'status' => 'error',
                'message' => 'invalid desk token'
            ]);
        }

        return response()->json($service->toggle($desk));
    }
}
