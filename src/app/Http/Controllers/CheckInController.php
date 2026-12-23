<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\CleanerDeskPreference;
use App\Models\Desk;
use App\Models\PlaySession;

class CheckInController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {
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

        $sittingHeight = $sittingHeight[0]->sitting_mm ?? 720;  // default height
        $sittingHeight = (int) $sittingHeight;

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
                'SELECT id, desk_id, ends_at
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

            $booking = $BookedDeskID[0];
            $BookedDeskID = $booking->desk_id;

            if ($PicoAtDeskID != $BookedDeskID) {
                return response()->json(['success' => false, 'error' => 'Check in attempted at the wrong desk.']);
            }

            $desk = Desk::find($BookedDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $desk->target_height = (int) $sittingHeight;
                
                $deskClient->moveTo($desk, $sittingHeight);

                // save the session
                PlaySession::firstOrCreate(
                    ['booking_id' => $booking->id, 'status' => 'active'],
                    [
                        'user_id' => $userID,
                        'desk_id' => $BookedDeskID,
                        'started_at' => now(),
                        'ends_at' => $booking->ends_at,
                    ]
                );
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }
            
        } elseif ($role == "admin" || $role == "manager") {
            $desk = Desk::find($PicoAtDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $desk->target_height = (int) $sittingHeight;
                
                $deskClient->moveTo($desk, $sittingHeight);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }

        } elseif ($role == "cleaning") {
            $DeskID = DB::select(
                'SELECT id 
                FROM desks'
                );

            if (empty($DeskID)) {
                return response()->json(['success' => false, 'error' => 'DeskID is empty']);
            }

            foreach ($DeskID as $aDesk) {
                $thisDeskID = $aDesk->id;

                $desk = Desk::find($thisDeskID);

                if (!$desk) {
                    return response()->json(['success' => false, 'error' => 'Desk not found.']);
                }

                // cleaning height
                $height = CleanerDeskPreference::where('user_id', $userID)
                    ->where('desk_id', $thisDeskID)
                    ->value('height_mm') ?? $sittingHeight;

                try {
                    $deskClient = new DeskClient();
                    $desk->target_height = $height;
                    
                    $deskClient->moveTo($desk, $height);
                } catch (\Throwable $e) {
                    return response()->json(['success' => false, 'error' => $e->getMessage()]);
                }
            }

        }

        return response()->json(['success' => true, 'error' => '']);
    }
    
}