<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Services\BookingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $bookings = $request->user()
            ->bookings()
            ->with(['court.venue'])
            ->latest('booking_date')
            ->latest('start_time')
            ->paginate(10);

        // ponytail: remove JSON fallback once P07-J8 adds resources/views/bookings/index.blade.php
        if (view()->exists('bookings.index')) {
            return view('bookings.index', compact('bookings'));
        }

        return response()->json($bookings);
    }

    public function store(StoreBookingRequest $request, BookingService $bookingService): RedirectResponse
    {
        $booking = $bookingService->create($request->user(), $request->validated());

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil dibuat.');
    }

    public function show(Booking $booking): View|JsonResponse
    {
        Gate::authorize('view', $booking);

        $booking->load(['court.venue', 'statusHistories.changedBy']);

        // ponytail: remove JSON fallback once P07-J8 adds resources/views/bookings/show.blade.php
        if (view()->exists('bookings.show')) {
            return view('bookings.show', compact('booking'));
        }

        return response()->json($booking);
    }

    public function cancel(Request $request, Booking $booking, BookingService $bookingService): RedirectResponse
    {
        Gate::authorize('cancel', $booking);

        $bookingService->cancel($booking, $request->user(), $request->input('note'));

        return redirect()
            ->route('bookings.show', $booking)
            ->with('success', 'Booking berhasil dibatalkan.');
    }
}
