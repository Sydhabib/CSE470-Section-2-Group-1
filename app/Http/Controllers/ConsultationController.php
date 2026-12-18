<?php

namespace App\Http\Controllers;

use App\Models\ConsultationBooking;
use App\Models\ConsultationSlot;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F37: faculty publish consultation slots; students book a seat; no double booking for a student at the same time
class ConsultationController extends Controller
{
    public function index(Request $request): View
    {
        $u = $request->user();
        $slots = ConsultationSlot::with(['faculty', 'bookings.student'])->whereDate('slot_date', '>=', now()->toDateString())
            ->orderBy('slot_date')->orderBy('start_time')->get();
        $mine = ConsultationBooking::with('slot.faculty')->where('student_id', $u->id)->latest()->get();
        return view('facilities.consultations', compact('slots', 'mine'));
    }

    public function storeSlot(Request $request): RedirectResponse
    {
        $v = $request->validate(['slot_date' => ['required', 'date', 'after_or_equal:today'], 'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'], 'location' => ['required', 'string', 'max:100'], 'capacity' => ['required', 'integer', 'between:1,10']]);
        $clash = ConsultationSlot::where('faculty_id', $request->user()->id)->whereDate('slot_date', $v['slot_date'])
            ->where('start_time', '<', $v['end_time'])->where('end_time', '>', $v['start_time'])->exists();
        if ($clash) {
            return back()->withErrors(['start_time' => 'You already have a consultation slot overlapping this time.']);
        }
        ConsultationSlot::create($v + ['faculty_id' => $request->user()->id]);
        return back()->with('success', 'Consultation slot published.');
    }

    public function book(Request $request, ConsultationSlot $slot): RedirectResponse
    {
        $v = $request->validate(['purpose' => ['required', 'string', 'min:5', 'max:200']]);
        $u = $request->user();
        if ($slot->faculty_id === $u->id) {
            return back()->withErrors(['purpose' => 'You cannot book your own slot.']);
        }
        if ($slot->activeCount() >= $slot->capacity) {
            return back()->withErrors(['purpose' => 'This slot is full.']);
        }
        $overlap = ConsultationBooking::where('student_id', $u->id)->where('status', 'booked')
            ->whereHas('slot', fn ($q) => $q->whereDate('slot_date', $slot->slot_date)->where('start_time', '<', $slot->end_time)->where('end_time', '>', $slot->start_time))->exists();
        if ($overlap) {
            return back()->withErrors(['purpose' => 'You already have a consultation at that time.']);
        }
        $b = $slot->bookings()->create(['student_id' => $u->id, 'purpose' => $v['purpose']]);
        AuditLogger::record('consultation.booked', $b);
        return back()->with('success', 'Consultation booked with ' . $slot->faculty->name . '.');
    }

    public function update(Request $request, ConsultationBooking $booking): RedirectResponse
    {
        $u = $request->user();
        $v = $request->validate(['status' => ['required', 'in:cancelled,attended,no_show'], 'faculty_note' => ['nullable', 'string', 'max:255']]);
        $isFaculty = $booking->slot->faculty_id === $u->id;
        abort_unless($isFaculty || ($booking->student_id === $u->id && $v['status'] === 'cancelled'), 403);
        $booking->update(['status' => $v['status'], 'faculty_note' => $v['faculty_note'] ?? $booking->faculty_note]);
        return back()->with('success', 'Booking marked ' . $v['status'] . '.');
    }
}
