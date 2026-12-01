<?php

use App\Enums\RoutineStatus;
use App\Models\AiRoutine;
use Illuminate\Support\Facades\URL;

/**
 * The pause link in a routine's email to its owner is a transport concern: only a valid
 * signature for that routine may pause it, with no sign-in.
 */
function routinePauseUrl(AiRoutine $routine): string
{
    return URL::temporarySignedRoute('routines.email-pause', now()->addDay(), ['routine' => $routine->public_id]);
}

describe('pausing a routine from its email', function (): void {
    it('asks first, then pauses the routine as its owner', function (): void {
        $fixture = routineFixture(['name' => 'Invoices']);
        $url = routinePauseUrl($fixture['routine']);

        $this->get($url)->assertOk()->assertSee('Pause “Invoices”?', false);
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);

        $this->post($url)->assertOk()->assertSee('is paused', false);
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Paused);
    });

    it('refuses a link without a valid signature', function (): void {
        $fixture = routineFixture();

        $this->get('/routines/'.$fixture['routine']->public_id.'/email-pause')->assertForbidden();
        $this->post(routinePauseUrl($fixture['routine']).'x')->assertForbidden();
        expect($fixture['routine']->fresh()->status)->toBe(RoutineStatus::Active);
    });

    it('refuses one routine\'s signature for another routine', function (): void {
        $fixture = routineFixture();
        $other = AiRoutine::factory()->forAgent($fixture['agent'])->create();
        $signature = parse_url(routinePauseUrl($fixture['routine']), PHP_URL_QUERY);

        $this->post('/routines/'.$other->public_id.'/email-pause?'.$signature)->assertForbidden();
        expect($other->fresh()->status)->toBe(RoutineStatus::Active);
    });
});
