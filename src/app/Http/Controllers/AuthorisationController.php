<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class AuthorisationController extends Controller
{
    public function __invoke($PicoAtDeskID, $rfid)
    {      
        // Find the user_id belonging to this RFID card
        $cardUser = DB::select(
            'SELECT id, user_id
            FROM cards 
            WHERE uid = :rfid', 
            ['rfid' => $rfid]
        );

        if (empty($cardUser)) {
            DB::insert(
                'INSERT INTO card_scans (desk_id, uid, was_recognized)
                VALUES (:PicoAtDeskID, :rfid, false)', 
                [
                    'PicoAtDeskID' => $PicoAtDeskID,
                    'rfid' => $rfid
                ]
            );

            return $this->return_failed();
        }

        $cardID = $cardUser[0]->id;

        if (is_null($cardID)) {
            DB::insert(
                'INSERT INTO card_scans (desk_id, uid, was_recognized)
                VALUES (:PicoAtDeskID, :rfid, false)', 
                [
                    'PicoAtDeskID' => $PicoAtDeskID,
                    'rfid' => $rfid
                ]
            );

            return $this->return_failed();
        }

        DB::insert(
            'INSERT INTO card_scans (card_id, desk_id, uid, was_recognized)
            VALUES (:cardID, :PicoAtDeskID, :rfid, true)', 
                [
                    'cardID' => $cardID,
                    'PicoAtDeskID' => $PicoAtDeskID,
                    'rfid' => $rfid
                ]
            );

        $userID = $cardUser[0]->user_id;

        if (is_null($userID)) {
            return $this->return_failed();
        }

        $cardUserRole = DB::select(
            'SELECT role
            FROM users 
            WHERE id = :userID', 
            ['userID' => $userID]
        );

        if (empty($cardUserRole)) {
            return $this->return_failed();
        }

        $role = $cardUserRole[0]->role;
        $access = false;
        $endsAt = "";

        if ($role == 'client') {
            // Check if that user_id is currently in the active schedule
            $now = now()->format('Y-m-d H:i:s');

            $activeSchedule = DB::select(
                'SELECT id, status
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

            if (!empty($activeSchedule)) {
                $status = $activeSchedule[0]->status;
                if ($status == "active") {
                    $isScheduled = true;
                } else {
                    $isScheduled = false;
                }
            } else {
                    $isScheduled = false;
            }

            if ($isScheduled) {
                $access = true;
                $bookingID = $activeSchedule[0]->id;

                $endsAt = DB::select(
                    'SELECT UNIX_TIMESTAMP(ends_at) AS ends_at
                    FROM bookings
                    WHERE id = :bookingID',
                    [
                        'bookingID' => $bookingID,
                    ]
                );

                if (empty($endsAt)) {
                    return $this->return_failed();
                }

                $endsAt = $endsAt[0]->ends_at;

            }

        } elseif ($role == 'cleaning' || $role == 'admin' || $role == 'manager') {
            $access = true;
        }

        return response()->json(
            [
                'user_id' => $userID,
                'access' => $access,
                'role' => $role,
                'ends_at' => $endsAt
            ]
        );
    }

    private function return_failed() {
        return response()->json([
                'user_id' => "",
                'access' => false,
                'role' => "none",
                'ends_at' => ""
            ]);
    }
}