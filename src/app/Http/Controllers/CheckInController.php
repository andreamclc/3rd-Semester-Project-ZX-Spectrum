<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

class CheckInController extends Controller
{
    public function __invoke($userID)
    {
        // Get the desk where the user is currently checked in
        $now = now()->format('Y-m-d H:i:s');

        $deskID = DB::select(
            'SELECT desk_id 
            FROM bookings
            WHERE starts_at <= :time_start
            AND ends_at > :time_end
            AND user_id = :user_id',
            [
                'time_start' => $now,
                'time_end'   => $now,
                'user_id'    => $userID
            ]
        );

        if (empty($deskID)) {
            return response()->json(['success' => false, 'error' => 'deskID is empty']);
        }

        $deskID = $deskID[0]->desk_id;

        // by default desk sets to sitting height at check in
        $sittingHeight = DB::select(
            'SELECT sitting_mm
            FROM users
            WHERE id = :user_id',
            ['user_id' => $userID]
        );

        if (empty($sittingHeight)) {
            return response()->json(['success' => false, 'error' => 'sittingHeight is empty']);
        }

        $sittingHeight = $sittingHeight[0]->sitting_mm;
        
        $desk = Desk::find($deskID);

        if (!$desk) {
            return response()->json(['success' => false, 'error' => 'Desk not found.']);
        }


        try {
            $deskClient = new DeskClient();
            $desk->target_height = (int) $sittingHeight;
            
            $deskClient->moveTo($desk, $sittingHeight);  // move to top
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}