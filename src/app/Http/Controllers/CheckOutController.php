<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;
use App\Models\PlaySession;

class CheckOutController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {
        $role = DB::select(
            'SELECT role
            FROM users 
            WHERE id = :user_id', 
            ['user_id' => $userID]
        );

        if (empty($role)) {
            return response()->json(['success' => false, 'error' => 'role is empty']);
        }

        $role = $role[0]->role;


        if ($role == "client") {
            // Get the desk where the user is currently checked in
            $now = now()->format('Y-m-d H:i:s');

            $BookedDeskID = DB::select(
                'SELECT desk_id 
                FROM bookings
                WHERE starts_at <= :time_start
                AND ends_at > :time_end
                AND user_id = :user_id
                AND status = "active"',
                [
                    'time_start' => $now,
                    'time_end'   => $now,
                    'user_id'    => $userID
                ]
            );

            if (empty($BookedDeskID)) {
                return response()->json(['success' => false, 'error' => 'BookedDeskID is empty']);
            }

            $BookedDeskID = $BookedDeskID[0]->desk_id;

            if ($PicoAtDeskID != $BookedDeskID) {
                return response()->json(['success' => false, 'error' => 'Check in attempted at the wrong desk.']);
            }

            $maxHeight = DB::select(
                'SELECT max_height
                FROM desks
                WHERE id = :desk_id',
                ['desk_id' => $BookedDeskID]
            );

            if (empty($maxHeight)) {
                return response()->json(['success' => false, 'error' => 'maxHeight is empty']);
            }

            $maxHeight = $maxHeight[0]->max_height;

            $desk = Desk::find($BookedDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $desk->target_height = (int) $maxHeight;
                
                $deskClient->moveTo($desk, $maxHeight);  // move to top

                // end the session
                PlaySession::where('user_id', $userID)
                    ->where('status', 'active')
                    ->update(['status' => 'ended', 'ended_at' => now()]);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }

        } elseif ($role == "admin" || $role == "manager") {
            $maxHeight = DB::select(
                'SELECT max_height
                FROM desks
                WHERE id = :desk_id',
                ['desk_id' => $PicoAtDeskID]
            );

            if (empty($maxHeight)) {
                return response()->json(['success' => false, 'error' => 'maxHeight is empty']);
            }

            $maxHeight = $maxHeight[0]->max_height;

            $desk = Desk::find($PicoAtDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $desk->target_height = (int) $maxHeight;
                
                $deskClient->moveTo($desk, $maxHeight);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }

        } elseif ($role == "cleaning") {
            $deskID = DB::select(
                'SELECT id, max_height
                FROM desks'
                );

            if (empty($deskID)) {
                return response()->json(['success' => false, 'error' => 'deskID is empty']);
            }

            foreach ($deskID as $thisDesk) {
                $thisDeskID = $thisDesk->id;
                $maxHeight = (int) $thisDesk->max_height;

                $desk = Desk::find($thisDeskID);

                if (!$desk) {
                    return response()->json(['success' => false, 'error' => 'Desk not found.']);
                }

                try {
                    $deskClient = new DeskClient();
                    $desk->target_height = $maxHeight;
                    
                    $deskClient->moveTo($desk, $maxHeight);
                } catch (\Throwable $e) {
                    return response()->json(['success' => false, 'error' => $e->getMessage()]);
                }
            }

        }

        return response()->json(['success' => true, 'error' => '']);
    }
}