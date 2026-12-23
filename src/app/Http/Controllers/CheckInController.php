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
        $now = now()->format('Y-m-d H:i:s');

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

        if (is_null($sittingHeight)) {
            return response()->json(['success' => false, 'error' => 'sittingHeight is NULL.']);
        }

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

        if (is_null($role)) {
            return response()->json(['success' => false, 'error' => 'role is NULL.']);
        }


        if ($role == "client") {
            // Get the desk where the user is currently checked in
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
            
            $BookingID = $BookedDeskID[0]->id;
            $ends_at = $BookedDeskID[0]->ends_at;
            $BookedDeskID = $BookedDeskID[0]->desk_id;

            if (is_null($BookedDeskID)) {
                return response()->json(['success' => false, 'error' => 'BookedDeskID is NULL.']);
            }

            if ($PicoAtDeskID != $BookedDeskID) {
                return response()->json(['success' => false, 'error' => 'Check in attempted at the wrong desk.']);
            }

            $desk = Desk::find($BookedDeskID);

            
            if (!$desk) {
                return response()->json(['success' => false, 'error' => 'Desk not found.']);
            }

            try {
                $deskClient = new DeskClient();
                $currHeight = $desk->current_height;
                $desk->target_height = (int) $sittingHeight;
                
                $deskClient->moveTo($desk, $sittingHeight);

                DB::insert(
                    'INSERT INTO play_sessions (user_id, booking_id, started_at, ends_at, status, created_at, updated_at)
                    VALUES (:userID, :BookingID, :started_at, :ends_at, "active", :created_at, :updated_at)', 
                    [
                        'userID' => $userID,
                        'BookingID' => $BookingID,
                        'started_at' => $now,
                        'ends_at' => $ends_at,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]
                );

                if (empty($playSessionID)) {
                    return response()->json(['success' => false, 'error' => 'playSessionID is empty']);
                }

                $playSessionID = $playSessionID[0]->id;

                if (is_null($playSessionID)) {
                    return response()->json(['success' => false, 'error' => 'playSessionID is NULL.']);
                }

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:BookedDeskID, :userID, :playSessionID, :currHeight, :sittingHeight, "preset", :now)', 
                    [
                        'BookedDeskID'=> $BookedDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'sittingHeight' => $sittingHeight,
                        'now' => $now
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
                $currHeight = $desk->current_height;
                $desk->target_height = (int) $sittingHeight;
                
                $deskClient->moveTo($desk, $sittingHeight);

                DB::insert(
                    'INSERT INTO play_sessions (user_id, started_at, status, created_at, updated_at)
                    VALUES (:userID, :started_at, "active", :created_at, :updated_at)', 
                    [
                        'userID' => $userID,
                        'started_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now
                    ]
                );

                if (empty($playSessionID)) {
                    return response()->json(['success' => false, 'error' => 'playSessionID is empty']);
                }

                $playSessionID = $playSessionID[0]->id;

                if (is_null($playSessionID)) {
                    return response()->json(['success' => false, 'error' => 'playSessionID is NULL.']);
                }

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :sittingHeight, "preset", :now)', 
                    [
                        'PicoAtDeskID'=> $PicoAtDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'sittingHeight' => $sittingHeight,
                        'now' => $now
                    ]
            );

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

            DB::insert(
                'INSERT INTO play_sessions (user_id, started_at, status, created_at, updated_at)
                VALUES (:userID, :started_at, "active", :created_at, :updated_at)', 
                [
                    'userID' => $userID,
                    'started_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now
                ]
            );

            if (empty($playSessionID)) {
                return response()->json(['success' => false, 'error' => 'playSessionID is empty']);
            }

            $playSessionID = $playSessionID[0]->id;

            if (is_null($playSessionID)) {
                return response()->json(['success' => false, 'error' => 'playSessionID is NULL.']);
            }

            foreach ($DeskID as $aDesk) {
                $thisDeskID = $aDesk->id;

                if (is_null($thisDeskID)) {
                    return response()->json(['success' => false, 'error' => 'thisDeskID is NULL.']);
                }

                $desk = Desk::find($thisDeskID);

                if (!$desk) {
                    return response()->json(['success' => false, 'error' => 'Desk not found.']);
                }

                try {
                    $deskClient = new DeskClient();
                    $currHeight = $desk->current_height;
                    $desk->target_height = $sittingHeight;
                    
                    $deskClient->moveTo($desk, $sittingHeight);
                } catch (\Throwable $e) {
                    return response()->json(['success' => false, 'error' => $e->getMessage()]);
                }

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:thisDeskID, :userID, :playSessionID, :currHeight, :sittingHeight, "preset", :now)', 
                    [
                        'thisDeskID'=> $thisDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'sittingHeight' => $sittingHeight,
                        'now' => $now
                    ]
                );
            }

        }

        return response()->json(['success' => true, 'error' => '']);
    }
    
}