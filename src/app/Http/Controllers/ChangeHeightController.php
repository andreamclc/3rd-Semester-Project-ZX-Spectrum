<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use App\Services\DeskClient;
use App\Models\Desk;

class ChangeHeightController extends Controller
{
    public function __invoke($PicoAtDeskID, $userID)
    {   
        $now = now()->format('Y-m-d H:i:s');

        $userHeights = DB::select(
            'SELECT sitting_mm, standing_mm
            FROM users
            WHERE id = :user_id',
            ['user_id' => $userID]
        );

        if (empty($userHeights)) {
            return response()->json(['success' => false, 'error' => 'userHeights is empty']);
        }

        $desk = Desk::find($PicoAtDeskID);

        if (!$desk) {
            return response()->json(['success' => false, 'error' => 'Desk not found.']);
        }

        $playSessionID = DB::select(
            'SELECT id
            FROM play_sessions
            WHERE user_id = :user_id
            AND desk_id = :desk_id
            AND status = "active"',
            [
                'user_id' => $userID,
                'desk_id' => $PicoAtDeskID
            ]
        );

        if (empty($playSessionID)) {
            return response()->json(['success' => false, 'error' => 'playSessionID is empty']);
        }

        $playSessionID = $playSessionID[0]->id;

        if (is_null($playSessionID)) {
            return response()->json(['success' => false, 'error' => 'playSessionID is NULL.']);
        }

        try {
            $deskClient = new DeskClient();
            $currHeight = $desk->current_height;
            $sittingHeight = $userHeights[0]->sitting_mm;
            $standingHeight = $userHeights[0]->standing_mm;

            if (is_null($currHeight)) {
                return response()->json(['success' => false, 'error' => 'currHeight is NULL.']);
            }

            if (is_null($sittingHeight)) {
                return response()->json(['success' => false, 'error' => 'sittingHeight is NULL.']);
            }

            if (is_null($standingHeight)) {
                return response()->json(['success' => false, 'error' => 'standingHeight is NULL.']);
            }

            $currHeight = (int) $currHeight;
            $sittingHeight = (int) $sittingHeight;
            $standingHeight = (int) $standingHeight;

            if (abs($currHeight - $sittingHeight) <= 2) {
                $desk->target_height = (int) $standingHeight;
                $deskClient->moveTo($desk, $standingHeight);

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :standingHeight, "manual", :now)', 
                    [
                        'PicoAtDeskID'=> $PicoAtDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'standingHeight' => $standingHeight,
                        'now' => $now
                    ]
                );

            } elseif (abs($currHeight - $standingHeight) <= 2) {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);

                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :sittingHeight, "manual", :now)', 
                    [
                        'PicoAtDeskID'=> $PicoAtDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'sittingHeight' => $sittingHeight,
                        'now' => $now
                    ]
                );

            } else {
                $desk->target_height = (int) $sittingHeight;
                $deskClient->moveTo($desk, $sittingHeight);  // if desk is in an unexpected position, default to sitting height
            
                DB::insert(
                    'INSERT INTO height_changes (desk_id, user_id, play_session_id, from_mm, to_mm, reason, created_at)
                    VALUES (:PicoAtDeskID, :userID, :playSessionID, :currHeight, :sittingHeight, "manual", :now)', 
                    [
                        'PicoAtDeskID'=> $PicoAtDeskID,
                        'userID' => $userID,
                        'playSessionID' => $playSessionID,
                        'currHeight' => $currHeight,
                        'sittingHeight' => $sittingHeight,
                        'now' => $now
                    ]
                );
            
            }

        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()]);
        }

        return response()->json(['success' => true, 'error' => '']);
    }
}