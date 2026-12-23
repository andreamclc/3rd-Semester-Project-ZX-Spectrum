<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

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

        $sittingHeight = $sittingHeight[0]->sitting_mm;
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

            $desk = Desk::find($BookedDeskID);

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

                try {
                    $deskClient = new DeskClient();
                    $desk->target_height = $sittingHeight;
                    
                    $deskClient->moveTo($desk, $sittingHeight);
                } catch (\Throwable $e) {
                    return response()->json(['success' => false, 'error' => $e->getMessage()]);
                }
            }

        }

        return response()->json(['success' => true, 'error' => '']);
    }
    
}