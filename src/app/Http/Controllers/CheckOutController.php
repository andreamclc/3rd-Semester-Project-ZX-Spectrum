<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Services\DeskClient;
use App\Models\Desk;

class CheckOutController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {
        $now = now()->format('Y-m-d H:i:s');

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

        if ($role == "NULL") {
            return response()->json(['success' => false, 'error' => 'role is null']);
        }


        if ($role == "client") {
            // Get the desk where the user is currently checked in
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

            if ($BookedDeskID == "NULL") {
                return response()->json(['success' => false, 'error' => 'BookedDeskID is null']);
            }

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

            if ($maxHeight == "NULL") {
                return response()->json(['success' => false, 'error' => 'maxHeight is null']);
            }

            $desk = Desk::find($BookedDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $currHeight = $desk->current_height;
                $desk->target_height = (int) $maxHeight;
                
                $deskClient->moveTo($desk, $maxHeight);  // move to top
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }

            DB::insert(
                'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :maxHeight, "preset" :now)', 
                [
                    'PicoAtDeskID'=> $PicoAtDeskID,
                    'userID' => $userID,
                    'playSessionID' => $playSessionID,
                    'currHeight' => $currHeight,
                    'maxHeight' => $maxHeight,
                    'now' => $now
                ]
            );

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

            if ($maxHeight == "NULL") {
                return response()->json(['success' => false, 'error' => 'maxHeight is null']);
            }

            $desk = Desk::find($PicoAtDeskID);

            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $currHeight = $desk->current_height;
                $desk->target_height = (int) $maxHeight;
                
                $deskClient->moveTo($desk, $maxHeight);
            } catch (\Throwable $e) {
                return response()->json(['success' => false, 'error' => $e->getMessage()]);
            }

            DB::insert(
                'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :maxHeight, "preset" :now)', 
                [
                    'PicoAtDeskID'=> $PicoAtDeskID,
                    'userID' => $userID,
                    'playSessionID' => $playSessionID,
                    'currHeight' => $currHeight,
                    'maxHeight' => $maxHeight,
                    'now' => $now
                ]
            );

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

                if ($thisDeskID == "NULL") {
                    return response()->json(['success' => false, 'error' => 'thisDeskID is null']);
                }

                $maxHeight = (int) $thisDesk->max_height;

                if ($maxHeight == "NULL") {
                    return response()->json(['success' => false, 'error' => 'maxHeight is null']);
                }

                $desk = Desk::find($thisDeskID);

                if (!$desk) {
                    return response()->json(['success' => false, 'error' => 'Desk not found.']);
                }

                try {
                    $deskClient = new DeskClient();
                    $currHeight = $desk->current_height;
                    $desk->target_height = $maxHeight;
                    
                    $deskClient->moveTo($desk, $maxHeight);
                } catch (\Throwable $e) {
                    return response()->json(['success' => false, 'error' => $e->getMessage()]);
                }

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :maxHeight, "preset" :now)', 
                    [
                        'PicoAtDeskID'=> $PicoAtDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'maxHeight' => $maxHeight,
                        'now' => $now
                    ]
                );
            }

        }

        DB::update(
            'UPDATE play_sessions
            SET ended_at = :now, status = "ended", updated_at = :now
            WHERE user_id = :userID
            AND desk_id = :PicoAtDeskID
            AND status = "active"',
            [
                'now' => $now
                'userID' => $userID,
                'PicoAtDeskID' => $PicoAtDeskID
            ]
        );

        return response()->json(['success' => true, 'error' => '']);
    }
}