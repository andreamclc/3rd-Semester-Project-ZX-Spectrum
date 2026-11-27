<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Desk;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BookingController extends Controller
{  
    private const OPENING_TIME = '09:00';
    private const CLOSING_TIME = '24:00'; 
    //display all desks and check their availability
    //for a selected time period  
    public function index(Request $request): View
    {
        // validate the selected times
        $validated = $request->validate([
            'starts_at' => [
                'nullable',
                'required_with:ends_at',
                'date'
            ],
            'ends_at' => [
                'nullable',
                'required_with:starts_at',
                'date',
                'after:starts_at'
            ],
        ]);

        // preserve the original input for the Blade view
        $startsAtInput = $validated['starts_at'] ?? null;
        $endsAtInput = $validated['ends_at'] ?? null;

        // check whether both times have been selected
        $availabilityChecked = $startsAtInput !== null
            && $endsAtInput !== null;

        // retrieve all desks
        $desks = Desk::query()
            ->orderBy('name')
            ->get();

        // only check availability when a time period is selected
        $startsAt = null;

        if ($availabilityChecked) {

            // convert the input strings into carbon date objects
            $startsAt = $this->parseBookingTime($startsAtInput);
            $endsAt = $this->parseBookingTime($endsAtInput);

            $bookingTimeError = $this->validateBookingPeriod(
                $startsAt,
                $endsAt
            );
            if ($bookingTimeError === null){
                // find bookings that overlap with the selected period
                $bookingsByDesk = Booking::query()
                    ->overlappingPeriod($startsAt, $endsAt)
                    ->get(['id', 'desk_id', 'starts_at', 'ends_at'])
                    ->groupBy('desk_id');

                // add availability info to each desk
                $desks->each(function (Desk $desk) use ($bookingsByDesk) {

                    $conflicts = $bookingsByDesk->get(
                        $desk->id,
                        collect()
                    );

                    $desk->setAttribute(
                        'is_available',
                        $conflicts->isEmpty()
                    );

                    $desk->setAttribute(
                        'conflicting_bookings',
                        $conflicts
                    );
                });
            }

            // determine whether the selected period starts in the future
            $bookingPeriodInFuture = $startsAt !== null
                && $startsAt->isFuture();

            // return the blade view
            return view('desks', compact(
                'desks',
                'startsAtInput',
                'endsAtInput',
                'availabilityChecked',
                'bookingPeriodInFuture',
                'bookingTimeError'
            ));
        }
    }


    
    //create a new desk booking
    public function store(Request $request): RedirectResponse
    {
        // validate the booking form
        $validated = $request->validate([
            'desk_id' => [
                'required',
                'integer',
                'exists:desks,id'
            ],
            'starts_at' => [
                'required',
                'date',
                'after:now'
            ],
            'ends_at' => [
                'required',
                'date',
                'after:starts_at'
            ],
        ]);

        // convert the submitted times into Carbon date objects
        $startsAt = $this->parseBookingTime(
            $validated['starts_at']
        );

        $endsAt = $this->parseBookingTime(
            $validated['ends_at']
        );

        $bookingTimeError = $this->validateBookingPeriod(
            $startsAt,
            $endsAt
        );

        if ($bookingTimeError !== null) {
            return back()
                ->withErrors([
                    'booking' => $bookingTimeError
                ])
                ->withInput();
        }

        // handle the booking inside a database transaction
        $booking = DB::transaction(function () use (
            $request,
            $validated,
            $startsAt,
            $endsAt
        ) {

            // lock the selected desk to prevent simultaneous bookings
            $desk = Desk::query()
                ->whereKey($validated['desk_id'])
                ->lockForUpdate()
                ->firstOrFail();

            // check if another active booking overlaps
            $hasOverlap = $desk->bookings()
                ->overlappingPeriod($startsAt, $endsAt)
                ->exists();

            // reject the booking if a conflict exists
            if ($hasOverlap) {
                return null;
            }

            // create the booking for the authenticated user
            return $request->user()->bookings()->create([
                'desk_id' => $desk->id,
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'status' => 'active',
            ]);
        });

        // return an error if the desk was already booked
        if ($booking === null) {
            return back()
                ->withErrors([
                    'booking' => 'This desk is already booked for part of that time. Please select another desk or time.'
                ])
                ->withInput();
        }

        // redirect after successful booking
        return back()->with(
        'status',
        'Your desk has been booked successfully.'
        );
    }


    
    // display bookings belonging to the authenticated user
     
    public function myBookings(Request $request): View
    {
        $bookings = $request->user()
            ->bookings()
            ->with('desk:id,name')
            ->orderBy('starts_at')
            ->get();

        return view('my-bookings', compact('bookings'));
    }


    
    //convert a submitted date string into a CarbonImmutable object
    
    private function parseBookingTime(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse($time);
    }

    // check whether a booking is in opening hours 
    private function validateBookingPeriod(
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt
    ): ?string {
        //NO OVERNIGHT HOURS GO HOME
        if(!$startsAt->isSameDaY($endsAt)){
            return 'Overnight booking ar not allowed.';
        }

        //get opening hours for the date
        $openingTime = CarbonImmutable::parse(
            $startsAt->toDateString() . ' ' . self::OPENING_TIME
        );

        $closingTime = CarbonImmutable::parse(
            $startsAt->toDateString() . ' ' . self::CLOSING_TIME
        );

        //check whether the booking is within opening hours
        if (
            $startsAt->lt($openingTime) ||
            $endsAt->gt($closingTime)
        ) {
            return 'Booking must be between'
                . self::OPENING_TIME . ' and '
                . self::CLOSING_TIME . '.';
        }

        return null;
    }
}
//fuck this