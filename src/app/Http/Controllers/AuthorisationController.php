<?php

namespace App\Http\Controllers;

use App\Models\Card;
use App\Models\CardScan;
use Illuminate\Support\Facades\DB;

class AuthorisationController extends Controller
{
    public function __invoke($rfid)
    {
        $rfid = Card::normalizeUid($rfid);

        // Find the user_id belonging to this RFID card
        $cardUser = DB::select(
            'SELECT id, user_id
            FROM cards 
            WHERE uid = :rfid
            AND is_active = 1', 
            ['rfid' => $rfid]
        );

        // save the scan
        CardScan::create([
            'card_id' => $cardUser[0]->id ?? null,
            'uid' => $rfid,
            'was_recognized' => !empty($cardUser),
            'scanned_at' => now(),
        ]);

        if (empty($cardUser)) {
            return $this->return_failed();
        }

        $userID = $cardUser[0]->user_id;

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
                AND user_id = :user_id',
                [
                    'time_start' => $now,
                    'time_end'   => $now,
                    'user_id'    => $userID
                ]
            );

            // Return true if they are scheduled right now, false otherwise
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