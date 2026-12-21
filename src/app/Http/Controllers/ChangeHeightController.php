<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

class ChangeHeightController extends Controller
{
    public function __invoke($userID)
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
                AND user_id = :user_id',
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

            $deskID = $BookedDeskID;

        } elseif ($role == "admin" || $role == "manager") {
            $deskID = $PicoAtDeskID;
        }

        $userHeights = DB::select(
            'SELECT sitting_mm, standing_mm
            FROM users
            WHERE id = :user_id',
            ['user_id' => $userID]
        );

        if (empty($userHeights)) {
            return response()->json(['success' => false, 'error' => 'userHeights is empty']);
        }

        $desk = Desk::find($deskID);

        if (!$desk) {
            return response()->json(['success' => false, 'error' => 'Desk not found.']);
        }

        try {
            $deskClient = new DeskClient();
            $currHeight = $desk->current_height;
            $sittingHeight = (int) $userHeights[0]->sitting_mm;
            $standingHeight = (int) $userHeights[0]->standing_mm;

            if (abs($currHeight - $sittingHeight) <= 2) {
                $desk->target_height = (int) $standingHeight;
                $deskClient->moveTo($desk, $standingHeight);
            } elseif (abs($currHeight - $standingHeight) <= 2) {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);
            } else {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);  // if desk is in an unexpected position, default to sitting height
            }
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}