<?php

namespace App\Services;

use App\Models\Card;
use App\Models\Desk;
use App\Models\PlaySession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Models\HeightChange;
use Illuminate\Support\Facades\Log;


class RfidSessionService 
{
    private DeskClient $deskClient;

    public function __construct(DeskClient $deskClient)
    {
        $this->deskClient = $deskClient;
    }

    public function process(Card $card, Desk $desk): array
    {
        return DB::transaction(function () use ($card, $desk)
        {
            $now = now(); 
            
            


            // lock and check the card
            $lockedCard = Card::query()
                ->whereKey($card->id)
                ->lockforUpdate()
                ->first();

            if (!$lockedCard || !$lockedCard->is_active || !$lockedCard->user_id)
            {
                return [
                    'ok' => false,
                    'code' => 'invalid_card',
                    'message' => 'This card is no longer valid.',
                ];
            }


            // lock user and desks 
            $user = User::query()
                ->whereKey($lockedCard->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $lockedDesk = Desk::query()
                ->whereKey($desk->id)
                ->lockForUpdate()
                ->firstOrFail();


            //check if there are any active sessions
            $deskSession = PlaySession::query()
                ->where('desk_id', $lockedDesk->id)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();
                
             //get height settings 
             $sittingHeight = $user->sitting_mm;
             $standingHeight = $user->standing_mm;

            //if occupied check who owns it 
            if ($deskSession){

                if ((int)$deskSession->user_id !== $user->id){

                    return [
                        'ok' => false,
                        'code' => 'desk_occupied',
                        'message' => 'this desk is already occupied',
                    ];
                }
            
                // find the last requested height
                $previousHeight = $lockedDesk->target_height ?? $lockedDesk->current_height;

                $target = $this->deskClient->moveTo($lockedDesk, (int) $standingHeight);

                $deskSession->update([
                    'status' => 'ended',
                    'ended_at' => $now,
                    'end_reason' => 'check_out',
                ]);

                $this->logHeightChange($lockedDesk, $user->id, $deskSession->id, $previousHeight, $target);

                return [
                    'ok' => true,
                    'action' => 'check_out',
                    'session_id' => $deskSession->id,
                    'message' => 'Checked out.',
                    'ended_at' => $now->toIso8601String(),
                    'target_height' => $target,
                ];
            }

            // check whether this user is active at another dcesk
            $userSession = PlaySession::query()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->lockForUpdate()
                ->first();

            if ($userSession) {
                return [
                    'ok' => false,
                    'code' => 'already_in_session',
                    'message' => 'You already have an active session at another desk',
                ];
            }

            //find valid booking for user and desk
            $booking = $lockedDesk->bookings()
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('starts_at', '<=', $now)
                ->where('ends_at', '>', $now)
                ->lockForUpdate()
                ->first();

            if (! $booking) {
                return [
                    'ok' => false,
                    'code' => 'no_booking',
                    'message' => 'no active booking at this desk',
                ];
            }

           
            //troubleshoot
            if (! $lockedDesk->linak_id) {

                return [
                    'ok' => false,
                    'code' => 'desk_not_configured',
                    'message' => 'This desk has not been connected to the simulator.',
                ];
            }

            //move command 
            $target = $this->deskClient->moveTo(
                $lockedDesk,
                (int) $standingHeight
            );


            //troubleshoot
            if ($target === null) {

                return [
                    'ok' => false,
                    'code' => 'desk_unavailable',
                    'message' => 'The desk is currently unavailable.',
                ];
            }

            // create play session
            $session = $user->playSessions()->create([
                'desk_id' => $lockedDesk->id,
                'booking_id' => $booking->id,
                'started_at' => $now,
                'ends_at' => $booking->ends_at,
                'status' => 'active',
            ]);


            return [
                'ok' => true,
                'action' => 'check_in',
                'session_id' => $session->id,
                'message' => 'Session started successfully.',
                'ends_at' => $session->ends_at->toIso8601String(), //this converts it to a standardized string for storage in databse cool i know
                'target_height' => $target,
            ];
        });
    }

    public function toggle(Desk $desk): array
    {
        return DB::transaction(function () use ($desk)
        {
            //lock the desks so other req wait(this is more for database tables than race conditions so we dont get partial writes)
            $lockedDesk = Desk::query()
                ->whereKey($desk->id)
                ->lockForUpdate()
                ->firstOrFail();

            $deskSession = PlaySession::query()
                ->where('desk_id', $lockedDesk->id)
                ->where('status', 'active')
                ->whereNull('ended_at')
                ->where('ends_at', '>', now())
                ->lockForUpdate()
                ->first();


            if (! $deskSession){
                return ['status' => 'rejected', 'message' => 'Nobody is checked in'];
            }

            // this basically loads the user, we could go with a simple bool is sitting go to standing 
            // but if anything resets or crashes they might get desynced, 
            // so this few lines of code take into account if the desk is closer to 
            // sitting or to standing and goes to the oposite one
            $user = User::findOrFail($deskSession->user_id);
            $current = (int) ($lockedDesk->target_height ?? $lockedDesk->current_height);
            $isStanding = abs($current - $user->standing_mm) < abs($current - $user->sitting_mm);
            $height = (int) ($isStanding ? $user->sitting_mm : $user->standing_mm);
            $target = $this->deskClient->moveTo($lockedDesk, $height);

            $this->logHeightChange($lockedDesk, $user->id, $deskSession->id, $current, $target);

             return $target === null
                ? ['status' => 'rejected', 'message' => 'Desk unavailable.']
                : ['status' => 'success', 'target_height' => $target];
        });
    }

    private function logHeightChange(Desk $desk, int $userId, int $sessionId, ?int $from, ?int $to): void
    {
        if ($to === null) {
            Log::warning('Desk height change failed', ['desk_id' => $desk->id, 'user_id' => $userId]);
            return;
        }

        HeightChange::create([
            'desk_id' => $desk->id,
            'user_id' => $userId,
            'play_session_id' => $sessionId,
            'from_mm' => $from ?? $to,
            'to_mm' => $to,
            'reason' => 'preset',
        ]);
    }
}