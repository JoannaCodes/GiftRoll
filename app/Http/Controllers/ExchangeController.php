<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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
        ]);

        $inviteToken = Str::random(48);
        $creatorCode = Str::upper(Str::random(10));
        $drawExchangeCode = Str::upper(Str::random(10));
        $exchangeId = (string) Str::uuid();

        DB::table('exchanges')->insert([
            'id' => $exchangeId,
            'title' => $data['title'],
            'event_date' => $data['event_date'] ?? null,
            'budget' => $data['budget'] ?? null,
            'theme' => $data['theme'],
            'status' => 'open',
            'invite_token_hash' => hash('sha256', $inviteToken),
            'creator_code_hash' => Hash::make($creatorCode),
            'creator_access_code_hash' => hash('sha256', $creatorCode),
            'encrypted_creator_code' => Crypt::encryptString($creatorCode),
            'draw_exchange_code_hash' => hash('sha256', $drawExchangeCode),
            'encrypted_draw_exchange_code' => Crypt::encryptString($drawExchangeCode),
            'encrypted_invite_token' => Crypt::encryptString($inviteToken),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put('giftroll_creator_'.$exchangeId, true);

        return redirect()->route('exchange.manage', $inviteToken);
    }

    public function accessExchange(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'shared_code' => ['required', 'string', 'size:10', 'alpha_num:ascii'],
        ]);

        $exchange = DB::table('exchanges')
            ->where('shared_code_hash', hash('sha256', Str::upper($data['shared_code'])))
            ->first();

        if (! $exchange || ! $exchange->encrypted_invite_token) {
            return back()->withErrors(['shared_code' => 'That exchange code doesn’t match.']);
        }

        return redirect()->route('exchange.join', Crypt::decryptString($exchange->encrypted_invite_token));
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

    public function joinPage(Request $request, string $token): View
    {
        $exchange = $this->findExchange($token);

        if ($exchange->status !== 'open') {
            return view('giftroll.join-closed', compact('exchange'));
        }

        $participants = DB::table('exchange_participants')
            ->where('exchange_id', $exchange->id)
            ->orderBy('created_at')
            ->pluck('name');

        return view('giftroll.join', [
            'exchange' => $exchange,
            'token' => $token,
            'participants' => $participants,
            'participantNames' => json_encode($participants, JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT),
        ]);
    }

    public function join(Request $request, string $token): View|RedirectResponse
    {
        $exchange = $this->findExchange($token);

        if ($exchange->status !== 'open') {
            return view('giftroll.join-closed', ['exchange' => $exchange]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'wishes' => ['nullable', 'array', 'list', 'max:3'],
            'wishes.*' => ['nullable', 'string', 'max:120'],
        ]);
        $name = trim($data['name']);
        $wishes = array_values(array_filter(array_map(
            fn ($wish) => trim($wish ?? ''),
            $data['wishes'] ?? [],
        ), fn ($wish) => $wish !== ''));
        $participantId = (string) Str::uuid();
        DB::transaction(function () use ($exchange, $participantId, $name, $wishes): void {
            $lockedExchange = DB::table('exchanges')->where('id', $exchange->id)->lockForUpdate()->firstOrFail();

            if ($lockedExchange->status !== 'open') {
                throw ValidationException::withMessages(['exchange' => 'This exchange has already closed.']);
            }

            $duplicate = DB::table('exchange_participants')
                ->where('exchange_id', $exchange->id)
                ->whereRaw('LOWER(name) = ?', [Str::lower($name)])
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'name' => 'That name has already joined. Add a last initial so everyone can tell you apart.',
                ]);
            }

            $shortCode = $lockedExchange->draw_exchange_code_hash !== null;

            do {
                $code = Str::upper(Str::random($shortCode ? 6 : 16));
                $codeHash = $shortCode
                    ? $this->shortCodeHash($exchange->id, $code)
                    : hash('sha256', $code);
            } while (DB::table('exchange_participants')->where('return_code_hash', $codeHash)->exists());

            DB::table('exchange_participants')->insert([
                'id' => $participantId,
                'exchange_id' => $exchange->id,
                'name' => $name,
                'wishes' => json_encode($wishes, JSON_THROW_ON_ERROR),
                'return_code_hash' => $codeHash,
                'encrypted_return_code' => Crypt::encryptString($code),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $request->session()->put('giftroll_private_draw_'.$participantId, true);

        return redirect()->route('exchange.my-draw', $participantId);
    }
    public function recover(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'return_code' => ['required', 'string', 'regex:/^(?:[A-Z0-9]{4}|[A-Z0-9]{6}|[A-Z0-9]{16})$/iD'],
            'draw_exchange_code' => ['nullable', 'string', 'size:10', 'alpha_num:ascii'],
        ]);

        $code = Str::upper($data['return_code']);
        $participant = null;

        if (strlen($code) !== 16) {
            $exchangeCode = Str::upper($data['draw_exchange_code'] ?? '');
            $exchangeId = DB::table('exchanges')
                ->where('draw_exchange_code_hash', hash('sha256', $exchangeCode))
                ->value('id');

            if ($exchangeId) {
                $participant = DB::table('exchange_participants')
                    ->where('exchange_id', $exchangeId)
                    ->where('return_code_hash', $this->shortCodeHash($exchangeId, $code))
                    ->first();
            }
        } else {
            $codeHash = hash('sha256', $code);
            $participant = DB::table('exchange_participants')
                ->where('return_code_hash', $codeHash)
                ->orWhere('legacy_return_code_hash', $codeHash)
                ->orWhere('reveal_token_hash', $codeHash)
                ->first();
        }

        if (! $participant) {
            return back()->withErrors(['return_code' => 'That private code doesn’t match. Check the code you saved when you joined.']);
        }

        $request->session()->put('giftroll_private_draw_'.$participant->id, true);

        return redirect()->route('exchange.my-draw', $participant->id);
    }

    public function myDraw(Request $request, string $id): Response
    {
        abort_unless($request->session()->get('giftroll_private_draw_'.$id) === true, 404);

        $participant = DB::table('exchange_participants')->where('id', $id)->firstOrFail();
        $exchange = DB::table('exchanges')->where('id', $participant->exchange_id)->firstOrFail();

        $ready = $exchange->status === 'drawn' && $participant->recipient_id !== null;
        $recipient = $ready && $request->boolean('reveal')
            ? DB::table('exchange_participants')->where('exchange_id', $exchange->id)->where('id', $participant->recipient_id)->firstOrFail()
            : null;
        $personalCode = $participant->encrypted_return_code
            ? Crypt::decryptString($participant->encrypted_return_code)
            : null;
        $wishes = json_decode($recipient->wishes ?? '[]', true, flags: JSON_THROW_ON_ERROR);

        $drawExchangeCode = $personalCode && strlen($personalCode) !== 16
            ? Crypt::decryptString($exchange->encrypted_draw_exchange_code)
            : null;

        return response()->view('giftroll.reveal', compact('exchange', 'participant', 'ready', 'recipient', 'personalCode', 'drawExchangeCode', 'wishes'))
            ->header('Cache-Control', 'private, no-store');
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

            if ($lockedExchange->status !== 'open') {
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

    public function reveal(Request $request, string $token, string $revealToken): RedirectResponse
    {
        $exchange = $this->findExchange($token);
        $participant = DB::table('exchange_participants')
            ->where('exchange_id', $exchange->id)
            ->where('reveal_token_hash', hash('sha256', $revealToken))
            ->firstOrFail();

        $request->session()->put('giftroll_private_draw_'.$participant->id, true);

        return redirect()->route('exchange.my-draw', $participant->id);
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

        $drawExchangeCode = $exchange->encrypted_draw_exchange_code
            ? Crypt::decryptString($exchange->encrypted_draw_exchange_code)
            : null;

        return response()->view('giftroll.manage', compact('exchange', 'participants', 'token', 'creatorCode', 'drawExchangeCode'))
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
