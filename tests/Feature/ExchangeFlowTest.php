<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExchangeFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_guest_codes_open_only_their_own_draw(): void
    {
        $this->withoutVite();

        $created = $this->post(route('exchange.create'), [
            'title' => 'Family gift swap',
            'theme' => 'evergreen',
        ])->assertRedirect();

        $managerUrl = $created->headers->get('Location');
        $manager = $this->get($managerUrl)->assertOk()->assertSee('Sign-up link')->assertDontSee('Copy draw link');
        $token = $manager->viewData('token');
        $creatorCode = $manager->viewData('creatorCode');
        $drawExchangeCode = $manager->viewData('drawExchangeCode');
        $joinUrl = route('exchange.join', $token);
        $legacyCode = 'OLDSIGNUP1';

        DB::table('exchanges')->update(['shared_code_hash' => hash('sha256', $legacyCode)]);

        $this->flushSession();
        $this->post(route('exchange.access'), ['shared_code' => strtolower($legacyCode)])->assertRedirect($joinUrl);
        $this->from($joinUrl)->post($joinUrl, ['name' => 'Ari', 'wishes' => ['A', 'B', 'C', 'D']])
            ->assertSessionHasErrors('wishes');
        $this->from($joinUrl)->post($joinUrl, ['name' => 'Ari', 'wishes' => [str_repeat('a', 121)]])
            ->assertSessionHasErrors('wishes.0');
        $ariUrl = $this->post($joinUrl, ['name' => 'Ari', 'wishes' => ['  A board game  ', ' ', '0']])
            ->assertRedirect()->headers->get('Location');
        $this->from($joinUrl)->post($joinUrl, ['name' => 'ari'])->assertSessionHasErrors('name');
        $ari = $this->get($ariUrl)->assertOk()->assertSee('is still wrapped')->assertSee('data-personal-qr', false);
        $ariCode = $ari->viewData('personalCode');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6}$/', $ariCode);
        $ari->assertSee('#draw='.$ariCode.'-'.$drawExchangeCode)->assertDontSee('A board game');

        $this->flushSession();
        $this->get($ariUrl)->assertNotFound();
        $this->post(route('exchange.recover'), ['return_code' => $ariCode])->assertSessionHasErrors('return_code');
        $this->post(route('exchange.recover'), ['return_code' => $ariCode, 'draw_exchange_code' => 'WRONGCODE1'])
            ->assertSessionHasErrors('return_code');
        $this->post(route('exchange.recover'), ['return_code' => strtolower($ariCode), 'draw_exchange_code' => strtolower($drawExchangeCode)])
            ->assertRedirect($ariUrl);
        $this->get($ariUrl)->assertSee('is still wrapped');
        $this->flushSession();

        $beaUrl = $this->post($joinUrl, ['name' => 'Bea', 'wishes' => ['A cookbook']])
            ->assertRedirect()->headers->get('Location');
        $beaCode = $this->get($beaUrl)->viewData('personalCode');
        $this->assertNotSame($ariCode, $beaCode);
        $this->post(route('exchange.draw', $token))->assertForbidden();
        $this->get($managerUrl)->assertDontSee($beaCode);

        $this->post(route('exchange.creator-access'), ['creator_code' => strtolower($creatorCode)])->assertRedirect($managerUrl);
        $this->get($managerUrl)->assertSee($ariCode)->assertSee($beaCode)->assertDontSee('A cookbook');
        $this->post(route('exchange.draw', $token))->assertRedirect($managerUrl.'#draw-result');
        $this->from($managerUrl)->post(route('exchange.draw', $token))->assertSessionHasErrors('exchange');
        $this->get($managerUrl)->assertSee('The draw is complete')->assertSee($ariCode)
            ->assertSee($creatorCode)->assertDontSee('Sign-up link')
            ->assertSee('Copy draw link')
            ->assertSee(route('home', ['mode' => 'join']).'#exchange='.$drawExchangeCode);

        $this->flushSession();
        $this->post(route('exchange.access'), ['shared_code' => $legacyCode])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('is closed');
        $this->post($joinUrl, ['name' => 'Late guest'])->assertSee('is closed');
        $this->post(route('exchange.result', $token), ['name' => 'Ari'])->assertMethodNotAllowed();
        $this->withSession(['giftroll_participant_'.basename($ariUrl) => true])->get($ariUrl.'?reveal=1')->assertNotFound();
        $this->from(route('home', ['mode' => 'join']))->post(route('exchange.recover'), ['return_code' => $creatorCode])
            ->assertSessionHasErrors('return_code');
        $this->post(route('exchange.recover'), ['return_code' => $ariCode, 'draw_exchange_code' => $drawExchangeCode])->assertRedirect($ariUrl);
        $this->get($ariUrl)->assertSee('Reveal my match')->assertDontSee('A cookbook');
        $this->get($beaUrl.'?reveal=1')->assertNotFound();
        $this->get($ariUrl.'?reveal=1')->assertSee('Bea')->assertSee('A cookbook')->assertDontSee('A board game');
        $this->get($ariUrl.'?reveal=1')->assertSee('A cookbook');

        $this->flushSession();
        $this->post(route('exchange.recover'), ['return_code' => $beaCode, 'draw_exchange_code' => $drawExchangeCode])->assertRedirect($beaUrl);
        $this->get($beaUrl.'?reveal=1')->assertSee('Ari')->assertSee('A board game')->assertSee('<li>0</li>', false);
    }

    public function test_only_an_authenticated_creator_can_replace_a_legacy_code(): void
    {
        $this->withoutVite();

        $managerUrl = $this->post(route('exchange.create'), ['title' => 'Legacy swap', 'theme' => 'evergreen'])
            ->assertRedirect()->headers->get('Location');
        $manager = $this->get($managerUrl)->assertOk();
        $oldCode = $manager->viewData('creatorCode');
        $replaceUrl = route('exchange.creator-code.replace', $manager->viewData('token'));

        DB::table('exchanges')->update(['encrypted_creator_code' => null]);
        $this->flushSession();
        $this->post($replaceUrl)->assertForbidden();
        $this->post(route('exchange.creator-access'), ['creator_code' => $oldCode])->assertRedirect($managerUrl);
        $this->get($managerUrl)->assertSee('Replace creator code');
        $this->post($replaceUrl)->assertRedirect($managerUrl);
        $newCode = $this->get($managerUrl)->viewData('creatorCode');
        $this->assertNotSame($oldCode, $newCode);
        $this->post($replaceUrl)->assertRedirect($managerUrl);
        $this->get($managerUrl)->assertSee($newCode);

        $this->flushSession();
        $this->post(route('exchange.creator-access'), ['creator_code' => $oldCode])->assertSessionHasErrors('creator_code');
        $this->post(route('exchange.creator-access'), ['creator_code' => $newCode])->assertRedirect($managerUrl);
        $this->get($managerUrl)->assertSee($newCode);
    }

    public function test_migration_backfills_a_resendable_code_and_preserves_the_old_code_and_assignment(): void
    {
        $migration = require database_path('migrations/2026_11_30_000001_add_private_draw_access.php');
        $migration->down();

        DB::table('exchanges')->insert([
            'id' => 'legacy-exchange',
            'title' => 'Legacy exchange',
            'status' => 'drawn',
            'invite_token_hash' => hash('sha256', 'legacy-invite'),
            'creator_code_hash' => 'legacy-creator',
        ]);
        $oldCode = 'OLDGUESTCODE1234';
        DB::table('exchange_participants')->insert([
            ['id' => 'first', 'exchange_id' => 'legacy-exchange', 'name' => 'First', 'recipient_id' => 'second', 'return_code_hash' => hash('sha256', $oldCode)],
            ['id' => 'second', 'exchange_id' => 'legacy-exchange', 'name' => 'Second', 'recipient_id' => 'first', 'return_code_hash' => null],
        ]);

        $migration->up();

        $first = DB::table('exchange_participants')->where('id', 'first')->first();
        $newCode = Crypt::decryptString($first->encrypted_return_code);
        $this->assertNotSame($oldCode, $newCode);
        $this->assertSame('second', $first->recipient_id);
        $this->post(route('exchange.recover'), ['return_code' => $oldCode])->assertRedirect(route('exchange.my-draw', 'first'));
        $this->flushSession();
        $this->post(route('exchange.recover'), ['return_code' => $newCode])->assertRedirect(route('exchange.my-draw', 'first'));
    }
}
