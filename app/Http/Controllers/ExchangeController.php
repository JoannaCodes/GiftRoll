<?php

namespace App\Http\Controllers;

use App\RevealStyle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ExchangeController extends Controller
{
    public function home(): View
    {
        return view('giftroll.home');
    }

    public function create(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:80'],
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'budget' => ['nullable', 'string', 'max:40'],
            'theme' => ['required', 'in:evergreen,berry,starlight'],
            'reveal_style' => ['sometimes', 'required', Rule::enum(RevealStyle::class)],
        ]);

        $inviteToken = Str::random(48);
        $creatorCode = Str::upper(Str::random(10));
        $exchangeId = (string) Str::uuid();

        DB::table('exchanges')->insert([
            'id' => $exchangeId,
            'title' => $data['title'],
            'event_date' => $data['event_date'] ?? null,
            'budget' => $data['budget'] ?? null,
            'theme' => $data['theme'],
            'reveal_style' => $data['reveal_style'] ?? RevealStyle::Envelope->value,
            'status' => 'open',
            'invite_token_hash' => hash('sha256', $inviteToken),
            'creator_code_hash' => Hash::make($creatorCode),
            'creator_access_code_hash' => hash('sha256', $creatorCode),
            'encrypted_creator_code' => Crypt::encryptString($creatorCode),
            'encrypted_invite_token' => Crypt::encryptString($inviteToken),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put('giftroll_creator_'.$exchangeId, true);

        return redirect()->route('exchange.manage', $inviteToken);
    }

    public function accessCreator(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'creator_code' => ['required', 'string', 'size:10', 'alpha_num:ascii'],
        ]);

        $exchange = DB::table('exchanges')
            ->where('creator_access_code_hash', hash('sha256', Str::upper($data['creator_code'])))
            ->first();

        if (! $exchange || ! $exchange->encrypted_invite_token) {
            return back()->withErrors(['creator_code' => 'That creator code doesn’t match.']);
        }

        $request->session()->put('giftroll_creator_'.$exchange->id, true);

        return redirect()->route('exchange.manage', Crypt::decryptString($exchange->encrypted_invite_token));
    }

    public function joinPage(Request $request, string $token): Response
    {
        $exchange = $this->findExchange($token);
        $codes = $request->session()->get('giftroll_joined_'.$exchange->id);
        if ($codes) {
            return response()->view('giftroll.joined', compact('exchange', 'token', 'codes'))
                ->header('Cache-Control', 'private, no-store');
        }

        if ($exchange->status === 'open') {
            $participants = DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                ->orderBy('created_at')->pluck('name');

            return response()->view('giftroll.join', compact('exchange', 'token', 'participants'))
                ->header('Cache-Control', 'private, no-store');
        }

        $participant = null;
        $recipient = null;
        if (! $request->session()->get('errors')?->has('return_code')) {
            $participant = DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                ->where('id', $request->session()->get('giftroll_guest_'.$exchange->id))->first();

            if ($participant?->recipient_id) {
                $recipient = DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                    ->where('id', $participant->recipient_id)->firstOrFail();
            }
        }

        $wishes = json_decode($recipient->wishes ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $revealSeen = $participant && $request->session()->get('giftroll_reveal_seen.'.$exchange->id.'.'.$participant->id, false);
        if ($recipient && ! $participant->match_revealed_at && ($revealSeen || ! $exchange->reveal_style)) {
            $this->recordMatchReveal($exchange->id, $participant->id);
        }

        $reelNames = [];
        if ($recipient && $exchange->reveal_style === 'slot-machine') {
            $reelNames = DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                ->where('id', '!=', $participant->id)->inRandomOrder()->limit(6)->pluck('name');
        }

        return response()->view('giftroll.reveal', compact('exchange', 'token', 'participant', 'recipient', 'wishes', 'revealSeen', 'reelNames'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function markRevealSeen(Request $request, string $token): Response
    {
        $exchange = $this->findExchange($token);
        $participantId = $request->session()->get('giftroll_guest_'.$exchange->id);
        abort_unless(
            $exchange->status === 'drawn' && $participantId && $request->input('participant') === $participantId
                && DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                    ->where('id', $participantId)->whereNotNull('recipient_id')->exists(),
            404,
        );

        $this->recordMatchReveal($exchange->id, $participantId);
        $request->session()->put('giftroll_reveal_seen.'.$exchange->id.'.'.$participantId, true);

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    public function join(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        $data = $request->validate([
            'guests' => ['required', 'array', 'list', 'min:1', 'max:20'],
            'guests.*' => ['required', 'array:name,wishes'],
            'guests.*.name' => ['required', 'string', 'max:60'],
            'guests.*.wishes' => ['nullable', 'array', 'list', 'max:3'],
            'guests.*.wishes.*' => ['nullable', 'string', 'max:120'],
        ]);

        $codes = DB::transaction(function () use ($exchange, $data): array {
            $lockedExchange = DB::table('exchanges')->where('id', $exchange->id)->lockForUpdate()->first();
            if ($lockedExchange?->status !== 'open') {
                throw ValidationException::withMessages(['exchange' => 'Sign-ups have closed. Enter your personal draw code to continue.']);
            }

            $names = DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                ->pluck('name')->map(fn (string $name) => Str::lower($name))->flip()->all();
            $codes = [];
            foreach ($data['guests'] as $index => $guest) {
                $name = trim($guest['name']);
                $normalized = Str::lower($name);
                if ($name === '' || isset($names[$normalized])) {
                    throw ValidationException::withMessages([
                        "guests.$index.name" => 'Enter a distinct name. Add a last initial if someone already joined with that name.',
                    ]);
                }
                $names[$normalized] = true;
                $wishes = array_values(array_filter(array_map(
                    fn ($wish) => trim($wish ?? ''), $guest['wishes'] ?? [],
                ), fn ($wish) => $wish !== ''));

                do {
                    $code = Str::upper(Str::random(8));
                    $hash = $this->shortCodeHash($exchange->id, $code);
                } while (DB::table('exchange_participants')->where('return_code_hash', $hash)->exists());

                DB::table('exchange_participants')->insert([
                    'id' => (string) Str::uuid(),
                    'exchange_id' => $exchange->id,
                    'name' => $name,
                    'wishes' => json_encode($wishes, JSON_THROW_ON_ERROR),
                    'return_code_hash' => $hash,
                    'encrypted_return_code' => Crypt::encryptString($code),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $codes[] = ['name' => $name, 'code' => $code];
            }

            return $codes;
        });

        return redirect()->route('exchange.join', $token)->with('giftroll_joined_'.$exchange->id, $codes);
    }

    public function redeem(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        $data = $request->validate([
            'return_code' => ['required', 'string', 'size:8', 'alpha_num:ascii'],
        ]);

        $participantId = $exchange->status === 'drawn'
            ? DB::table('exchange_participants')->where('exchange_id', $exchange->id)
                ->where('return_code_hash', $this->shortCodeHash($exchange->id, Str::upper(trim($data['return_code']))))
                ->whereNotNull('recipient_id')->value('id')
            : null;

        if ($participantId === null) {
            return redirect()->route('exchange.join', $token)->withErrors([
                'return_code' => $exchange->status === 'drawn'
                    ? 'That code doesn’t match this exchange. Check it or ask your host to resend it.'
                    : 'The draw hasn’t opened yet.',
            ]);
        }

        $request->session()->put('giftroll_guest_'.$exchange->id, $participantId);

        return redirect()->route('exchange.join', $token);
    }

    public function forgetGuest(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        $request->session()->forget('giftroll_guest_'.$exchange->id);

        return redirect()->route('exchange.join', $token);
    }

    public function managePage(Request $request, string $token): View|Response
    {
        $exchange = $this->findExchange($token);
        $isCreator = $request->session()->get('giftroll_creator_'.$exchange->id) === true;

        if (! $isCreator) {
            return view('giftroll.creator-access', compact('exchange', 'token'));
        }

        return $this->managerView($exchange, $token);
    }

    public function verifyCreator(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        $data = $request->validate([
            'creator_code' => ['required', 'string', 'max:40'],
        ]);

        $accessHash = hash('sha256', Str::upper($data['creator_code']));

        if (! hash_equals($exchange->creator_access_code_hash ?? '', $accessHash)
            && ! Hash::check($data['creator_code'], $exchange->creator_code_hash)) {
            return back()->withErrors(['creator_code' => 'That creator code doesn’t match.']);
        }

        $request->session()->put('giftroll_creator_'.$exchange->id, true);

        return redirect()->route('exchange.manage', $token);
    }

    public function draw(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);

        if ($request->session()->get('giftroll_creator_'.$exchange->id) !== true) {
            abort(403);
        }

        DB::transaction(function () use ($exchange): void {
            $lockedExchange = DB::table('exchanges')->where('id', $exchange->id)->lockForUpdate()->first();

            if ($lockedExchange?->status === 'drawn') {
                return;
            }
            if ($lockedExchange?->status !== 'open') {
                throw ValidationException::withMessages(['exchange' => 'This exchange has already been closed.']);
            }

            $participants = DB::table('exchange_participants')
                ->where('exchange_id', $exchange->id)
                ->orderBy('created_at')
                ->get();

            if ($participants->count() < 2) {
                throw ValidationException::withMessages(['exchange' => 'At least two people need to join before the draw.']);
            }

            $recipients = null;

            for ($attempt = 0; $attempt < 10000; $attempt++) {
                $candidate = $participants->shuffle()->values();
                $hasSelfMatch = $participants->values()->contains(
                    fn ($giver, $index) => $giver->id === $candidate[$index]->id,
                );

                if (! $hasSelfMatch) {
                    $recipients = $candidate;
                    break;
                }
            }

            if ($recipients === null) {
                throw ValidationException::withMessages(['exchange' => 'The draw could not be prepared. Please try again.']);
            }

            foreach ($participants->values() as $index => $giver) {
                DB::table('exchange_participants')->where('id', $giver->id)->update([
                    'recipient_id' => $recipients[$index]->id,
                    'updated_at' => now(),
                ]);
            }

            DB::table('exchanges')->where('id', $exchange->id)->update([
                'status' => 'drawn',
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('exchange.manage', $token)
            ->withFragment('draw-result')
            ->with('giftroll_draw_completed', $exchange->id);
    }

    private function findExchange(string $token): object
    {
        return DB::table('exchanges')
            ->where('invite_token_hash', hash('sha256', $token))
            ->firstOrFail();
    }

    private function shortCodeHash(string $exchangeId, string $code): string
    {
        return hash_hmac('sha256', $exchangeId.':'.$code, config('app.key'));
    }

    private function recordMatchReveal(string $exchangeId, string $participantId): void
    {
        DB::table('exchange_participants')->where('exchange_id', $exchangeId)
            ->where('id', $participantId)->whereNull('match_revealed_at')
            ->update(['match_revealed_at' => now()]);
    }

    private function managerView(object $exchange, string $token): Response
    {
        $participants = DB::table('exchange_participants')
            ->where('exchange_id', $exchange->id)
            ->orderBy('created_at')
            ->get();

        foreach ($participants as $participant) {
            $participant->personalCode = $participant->encrypted_return_code
                ? Crypt::decryptString($participant->encrypted_return_code)
                : null;
        }

        $creatorCode = $exchange->encrypted_creator_code
            ? Crypt::decryptString($exchange->encrypted_creator_code)
            : null;

        return response()->view('giftroll.manage', compact('exchange', 'participants', 'token', 'creatorCode'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function replaceCreatorCode(Request $request, string $token): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        abort_unless($request->session()->get('giftroll_creator_'.$exchange->id) === true, 403);

        $creatorCode = Str::upper(Str::random(10));

        DB::table('exchanges')->where('id', $exchange->id)->whereNull('encrypted_creator_code')->update([
            'creator_code_hash' => Hash::make($creatorCode),
            'creator_access_code_hash' => hash('sha256', $creatorCode),
            'encrypted_creator_code' => Crypt::encryptString($creatorCode),
            'encrypted_invite_token' => Crypt::encryptString($token),
            'updated_at' => now(),
        ]);

        return redirect()->route('exchange.manage', $token);
    }
}
