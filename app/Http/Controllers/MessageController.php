<?php

namespace App\Http\Controllers;

use App\Models\AssetLoan;
use App\Models\ConsultationBooking;
use App\Models\Message;
use App\Models\Rental;
use App\Models\RoomBooking;
use App\Models\TutoringSession;
use App\Models\User;
use DateTimeInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

// F47: every chat belongs to one booking (rental, tutoring session, room booking, consultation, equipment loan).
// Only the people in that booking (and admins) can read or write.
class MessageController extends Controller
{
    public const TYPES = [
        'rental' => Rental::class,
        'tutoring' => TutoringSession::class,
        'room_booking' => RoomBooking::class,
        'consultation' => ConsultationBooking::class,
        'asset_loan' => AssetLoan::class,
    ];

    private const RELATIONS = [
        'rental' => ['resource'],
        'tutoring' => ['tutor.user'],
        'room_booking' => ['room'],
        'consultation' => ['slot.faculty'],
        'asset_loan' => ['asset'],
    ];

    public static function participants(string $type, $model): array
    {
        $ids = match ($type) {
            'rental' => [$model->borrower_id, $model->resource?->owner_id],
            'tutoring' => [$model->student_id, $model->tutor?->user_id],
            'room_booking' => [$model->booked_by],
            'consultation' => [$model->student_id, $model->slot?->faculty_id],
            'asset_loan' => [$model->borrower_id, $model->issued_by],
            default => [],
        };
        return array_values(array_unique(array_map('intval', array_filter($ids, fn ($v) => $v !== null))));
    }

    public static function title(string $type, $m): string
    {
        return match ($type) {
            'rental' => "Rental #{$m->id}: " . ($m->resource?->title ?? 'Deleted resource'),
            'tutoring' => "Tutoring #{$m->id}: " . ($m->tutor?->user?->name ?? 'Unknown tutor')
                . ($m->starts_at instanceof DateTimeInterface ? ' ' . $m->starts_at->format('d M H:i') : ($m->starts_at ? ' ' . $m->starts_at : '')),
            'room_booking' => 'Room ' . ($m->room?->room_code ?? 'Removed') . ": {$m->course_or_event}",
            'consultation' => 'Consultation with ' . ($m->slot?->faculty?->name ?? 'Unknown faculty'),
            'asset_loan' => 'Loan ' . ($m->asset?->asset_tag ?? 'Removed') . ': ' . ($m->asset?->name ?? 'Unknown asset'),
            default => "Thread #{$m->id}",
        };
    }

    // all bookings the user is part of
    public static function myThreads(User $u): array
    {
        $list = [];
        $rentals = Rental::with('resource')
            ->where(fn ($q) => $q->where('borrower_id', $u->id)->orWhereHas('resource', fn ($rq) => $rq->where('owner_id', $u->id)))
            ->latest()->orderByDesc('id')->limit(20)->get();
        foreach ($rentals as $m) {
            $list[] = ['rental', $m];
        }
        $sessions = TutoringSession::with('tutor.user')
            ->where(fn ($q) => $q->where('student_id', $u->id)->orWhereHas('tutor', fn ($tq) => $tq->where('user_id', $u->id)))
            ->latest()->orderByDesc('id')->limit(20)->get();
        foreach ($sessions as $m) {
            $list[] = ['tutoring', $m];
        }
        $bookings = RoomBooking::with('room')
            ->where('booked_by', $u->id)
            ->latest()->orderByDesc('id')->limit(10)->get();
        foreach ($bookings as $m) {
            $list[] = ['room_booking', $m];
        }
        $consultations = ConsultationBooking::with('slot.faculty')
            ->where(fn ($q) => $q->where('student_id', $u->id)->orWhereHas('slot', fn ($sq) => $sq->where('faculty_id', $u->id)))
            ->latest()->orderByDesc('id')->limit(10)->get();
        foreach ($consultations as $m) {
            $list[] = ['consultation', $m];
        }
        $loans = AssetLoan::with('asset')
            ->where(fn ($q) => $q->where('borrower_id', $u->id)->orWhere('issued_by', $u->id))
            ->latest()->orderByDesc('id')->limit(10)->get();
        foreach ($loans as $m) {
            $list[] = ['asset_loan', $m];
        }
        return $list;
    }

    public function index(Request $request): View
    {
        $items = self::myThreads($request->user());
        $byType = [];
        foreach ($items as [$type, $m]) {
            $byType[$type][] = (int) $m->id;
        }
        $lastIds = [];
        foreach ($byType as $type => $ids) {
            $rows = Message::query()
                ->selectRaw('MAX(id) as max_id')
                ->where('thread_type', $type)
                ->whereIn('thread_id', array_values(array_unique($ids)))
                ->groupBy('thread_id')
                ->pluck('max_id')
                ->all();
            foreach ($rows as $mid) {
                if ($mid !== null) {
                    $lastIds[] = (int) $mid;
                }
            }
        }
        $lastMessages = $lastIds
            ? Message::with('sender')->whereIn('id', $lastIds)->get()->keyBy(fn ($msg) => $msg->thread_type . ':' . (int) $msg->thread_id)
            : collect();

        $threads = collect($items)->map(function ($t) use ($lastMessages) {
            [$type, $m] = $t;
            $last = $lastMessages->get($type . ':' . (int) $m->id);
            return [
                'type' => $type,
                'id' => (int) $m->id,
                'title' => self::title($type, $m),
                'status' => $m->status ?? '',
                'last' => $last,
            ];
        })->sortByDesc(fn ($t) => $t['last']?->id ?? 0)->values();

        return view('governance.messages', compact('threads'));
    }

    public function show(Request $request, string $type, string $id): View
    {
        [$threadId, $model] = $this->resolve($request, $type, $id);
        $messages = Message::with('sender')
            ->where('thread_type', $type)
            ->where('thread_id', $threadId)
            ->orderBy('id')
            ->get();
        return view('governance.thread', [
            'type' => $type,
            'id' => $threadId,
            'title' => self::title($type, $model),
            'messages' => $messages,
            'model' => $model,
        ]);
    }

    public function store(Request $request, string $type, string $id): RedirectResponse
    {
        [$threadId] = $this->resolve($request, $type, $id);
        $v = $request->validate(['body' => ['required', 'string', 'max:2000']]);
        $body = trim($v['body']);
        if ($body === '') {
            return back()->withErrors(['body' => 'Message cannot be empty.']);
        }
        Message::create([
            'thread_type' => $type,
            'thread_id' => $threadId,
            'sender_id' => $request->user()->id,
            'body' => $body,
        ]);
        return back();
    }

    private function resolve(Request $request, string $type, string $id): array
    {
        abort_unless(array_key_exists($type, self::TYPES) && ctype_digit($id), 404);
        $threadId = (int) $id;
        abort_unless($threadId > 0, 404);
        $model = self::TYPES[$type]::with(self::RELATIONS[$type] ?? [])->findOrFail($threadId);
        $u = $request->user();
        abort_unless($u->isAdmin() || in_array((int) $u->id, self::participants($type, $model), true), 403, 'You are not part of this booking.');
        return [$threadId, $model];
    }
}