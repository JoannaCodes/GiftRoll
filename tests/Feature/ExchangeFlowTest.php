<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ExchangeFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_slot_machine_shows_guest_names_after_code_verification(): void
    {
        [$manageUrl, $joinUrl] = $this->createExchange(['reveal_style' => 'slot-machine']);
        $this->post($joinUrl, ['guests' => [['name' => 'Ana'], ['name' => 'Ben'], ['name' => 'Casey']]])
            ->assertRedirect($joinUrl);
        $codes = array_column($this->get($joinUrl)->viewData('codes'), 'code', 'name');
        $this->post($manageUrl.'/draw')->assertRedirect();
        $this->app['session']->flush();

        $this->get($joinUrl)->assertDontSee('data-reveal-stage', false)->assertDontSee('Casey');
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ana']])->assertRedirect($joinUrl);
        $this->get($joinUrl)
            ->assertSee('data-style="slot-machine"', false)
            ->assertSee('<span>Ben</span>', false)
            ->assertSee('<span>Casey</span>', false)
            ->assertDontSee('<span>Ana</span>', false);
    }

    public function test_reveal_styles_are_saved_and_verified_per_guest_session(): void
    {
        $this->post(route('exchange.create'), ['title' => 'Bad style', 'theme' => 'evergreen', 'reveal_style' => 'unknown'])
            ->assertSessionHasErrors('reveal_style');
        $this->get(route('home'))->assertSee('Preview reveal')->assertSee('Swipe to reveal');

        foreach (['envelope', 'gift-flip', 'slot-machine', 'scratch-off'] as $style) {
            [, $joinUrl] = $this->createExchange(['title' => $style, 'reveal_style' => $style]);
            $this->assertDatabaseHas('exchanges', ['title' => $style, 'reveal_style' => $style]);
        }

        [$manageUrl, $joinUrl] = $this->createExchange();
        $this->assertDatabaseHas('exchanges', ['title' => 'Gift swap', 'reveal_style' => 'envelope']);
        $this->post($joinUrl, ['guests' => [['name' => 'Ana'], ['name' => 'Ben']]])->assertRedirect($joinUrl);
        $confirmation = $this->get($joinUrl);
        $codes = array_column($confirmation->viewData('codes'), 'code', 'name');
        $this->post($manageUrl.'/draw')->assertRedirect();

        $guests = DB::table('exchange_participants')->pluck('id', 'name');
        $this->get($manageUrl)->assertSee('Not yet revealed')->assertDontSee('Match revealed');
        $this->postJson($joinUrl.'/reveal-seen', ['participant' => $guests['Ana']])->assertNotFound();
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ana']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('data-reveal-seen="false"', false)->assertSee('data-style="envelope"', false);
        $this->postJson($joinUrl.'/reveal-seen', ['participant' => $guests['Ben']])->assertNotFound();
        $this->postJson($joinUrl.'/reveal-seen', ['participant' => $guests['Ana']])->assertNoContent();
        $this->postJson($joinUrl.'/reveal-seen', ['participant' => $guests['Ana']])->assertNoContent();
        $this->get($joinUrl)->assertSee('data-reveal-seen="true"', false);
        $this->get($manageUrl)->assertSee('Match revealed')->assertSee('Not yet revealed');
        $this->assertNotNull(DB::table('exchange_participants')->where('id', $guests['Ana'])->value('match_revealed_at'));
        $this->assertNull(DB::table('exchange_participants')->where('id', $guests['Ben'])->value('match_revealed_at'));

        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ben']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('data-reveal-seen="false"', false);
        $this->postJson($joinUrl.'/reveal-seen', ['participant' => $guests['Ana']])->assertNotFound();
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ana']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('data-reveal-seen="true"', false);

        DB::table('exchanges')->where('title', 'Gift swap')->update(['reveal_style' => null]);
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ben']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertDontSee('data-reveal-stage', false)->assertSee('data-match-name', false);
        $this->get($manageUrl)->assertDontSee('Not yet revealed');
    }

    public function test_shared_link_accepts_a_batch_and_reveals_each_guests_saved_assignment(): void
    {
        [$manageUrl, $joinUrl, $creatorCode] = $this->createExchange();

        $this->get($joinUrl)->assertSee('Add another person');
        $this->from($joinUrl)->post($joinUrl, ['guests' => [
            ['name' => 'Ana', 'wishes' => ['A board game']],
            ['name' => 'Ben', 'wishes' => ['A book']],
        ]])->assertRedirect($joinUrl);

        $confirmation = $this->get($joinUrl)->assertSee('Guests added')->assertSee('Ana')->assertSee('Ben');
        $this->assertStringContainsString('no-store', $confirmation->headers->get('Cache-Control'));
        $codes = array_column($confirmation->viewData('codes'), 'code', 'name');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $codes['Ana']);
        $this->assertNotSame($codes['Ana'], $codes['Ben']);

        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ana']])->assertSessionHasErrors('return_code');
        $this->post($manageUrl.'/draw')->assertRedirect();
        $this->post($manageUrl.'/draw')->assertRedirect();

        $this->app['session']->flush();
        $this->get($joinUrl)->assertSee('Personal draw code')->assertDontSee('A book');
        $this->post($joinUrl.'/draw', ['return_code' => ' '.strtolower($codes['Ana']).' '])->assertRedirect($joinUrl);
        $result = $this->get($joinUrl)->assertSee('A book')->assertDontSee('A board game');
        $this->assertStringContainsString('no-store', $result->headers->get('Cache-Control'));
        $this->get($joinUrl)->assertSee('A book');
        $this->delete($joinUrl.'/draw')->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('Personal draw code')->assertDontSee('A book');
        $this->post($joinUrl.'/draw', ['return_code' => '00000000'])->assertSessionHasErrors('return_code');
        $this->get($joinUrl)->assertSee('Personal draw code')->assertDontSee('A book');
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ben']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('A board game')->assertDontSee('A book');

        $this->app['session']->flush();
        $this->post($joinUrl.'/draw', ['return_code' => $codes['Ben']])->assertRedirect($joinUrl);
        $this->get($joinUrl)->assertSee('A board game');

        $this->app['session']->flush();
        $this->post(route('exchange.creator-access'), ['creator_code' => $creatorCode])->assertRedirect($manageUrl);
        $this->get($manageUrl)->assertSee($joinUrl)->assertSee($codes['Ana'])->assertSee($codes['Ben'])
            ->assertDontSee('A board game')->assertDontSee('A book');
    }

    public function test_invalid_batches_are_atomic_and_codes_are_scoped_to_their_exchange(): void
    {
        [$manageUrl, $joinUrl] = $this->createExchange();
        $this->post($joinUrl, ['guests' => [['name' => 'Ana']]])->assertRedirect($joinUrl);
        $code = $this->get($joinUrl)->assertSee('You’re in!')->viewData('codes')[0]['code'];

        $this->from($joinUrl)->post($joinUrl, ['guests' => [
            ['name' => 'Ben'], ['name' => '  ana  '],
        ]])->assertSessionHasErrors('guests.1.name');
        $this->assertDatabaseCount('exchange_participants', 1);
        $this->from($joinUrl)->post($joinUrl, ['guests' => [
            ['name' => 'Ben'], ['name' => 'BEN'],
        ]])->assertSessionHasErrors('guests.1.name');
        $this->assertDatabaseCount('exchange_participants', 1);
        $this->from($joinUrl)->post($joinUrl, ['guests' => [['name' => '   ']]])->assertSessionHasErrors('guests.0.name');
        $this->post($manageUrl.'/draw')->assertSessionHasErrors('exchange');

        [$otherManage, $otherJoin] = $this->createExchange();
        $this->post($otherJoin, ['guests' => [['name' => 'Ari'], ['name' => 'Bea']]])->assertRedirect();
        $this->post($otherManage.'/draw')->assertRedirect();
        $this->post($otherJoin.'/draw', ['return_code' => $code])->assertSessionHasErrors('return_code');
        $this->from($otherJoin)->post($otherJoin, ['guests' => [['name' => 'Late guest']]])->assertSessionHasErrors('exchange');
        $this->assertDatabaseCount('exchange_participants', 3);
    }

    public function test_database_rejects_a_recipient_from_another_exchange(): void
    {
        [, $firstJoin] = $this->createExchange();
        $this->post($firstJoin, ['guests' => [['name' => 'Ana']]]);
        [, $secondJoin] = $this->createExchange();
        $this->post($secondJoin, ['guests' => [['name' => 'Ben']]]);

        $this->expectException(QueryException::class);
        DB::table('exchange_participants')->where('name', 'Ana')
            ->update(['recipient_id' => DB::table('exchange_participants')->where('name', 'Ben')->value('id')]);
    }

    public function test_database_rejects_assigning_a_recipient_twice(): void
    {
        [, $joinUrl] = $this->createExchange();
        $this->post($joinUrl, ['guests' => [['name' => 'Ana'], ['name' => 'Ben'], ['name' => 'Chris']]]);
        $recipient = DB::table('exchange_participants')->where('name', 'Chris')->value('id');
        DB::table('exchange_participants')->where('name', 'Ana')->update(['recipient_id' => $recipient]);

        $this->expectException(QueryException::class);
        DB::table('exchange_participants')->where('name', 'Ben')->update(['recipient_id' => $recipient]);
    }

    private function createExchange(array $attributes = []): array
    {
        $manageUrl = $this->post(route('exchange.create'), $attributes + ['title' => 'Gift swap', 'theme' => 'evergreen'])
            ->assertRedirect()->headers->get('Location');

        return [$manageUrl, str_replace('/manage/', '/join/', $manageUrl), $this->get($manageUrl)->viewData('creatorCode')];
    }
}
