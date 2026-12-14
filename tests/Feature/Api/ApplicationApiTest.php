<?php

namespace Tests\Feature\Api;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Estate;
use Illuminate\Support\Str;

/**
 * The admin's sign-up list and detail (read-only), scoped to the current estate
 */
class ApplicationApiTest extends ApiTestCase
{
    private function application(Estate $estate, array $main = [], array $attributes = [], ?array $co = null): Application
    {
        $application = Application::create(array_merge([
            'uuid' => (string) Str::uuid(),
            'estate_id' => $estate->id,
            'shares_apartment' => false,
            'earliest_move_in' => '2027-10-01',
            'max_gross_rent' => 2400,
            'exteriors' => ['balcony'],
            'total_persons' => 1,
            'adults_count' => 1,
            'children_count' => 0,
            'has_pets' => false,
            'has_car' => false,
            'submission_id' => (string) Str::ulid(),
            'submitted_ip' => '127.0.0.1',
            'submitted_user_agent' => 'Test',
            'submitted_at' => now(),
        ], $attributes));

        $this->applicant($application, Applicant::MAIN, 1, $main);
        if ($co !== null) {
            $this->applicant($application, Applicant::CO, 2, $co);
        }

        return $application;
    }

    private function applicant(Application $application, string $role, int $position, array $attributes): Applicant
    {
        return $application->applicants()->create(array_merge([
            'role' => $role,
            'position' => $position,
            'salutation' => 'frau',
            'first_name' => 'Anna',
            'last_name' => 'Muster',
            'street' => 'Rötelstrasse',
            'street_number' => '12',
            'postal_code' => '8006',
            'city' => 'Zürich',
            'birth_date' => '1990-04-01',
            'marital_status' => 'married',
            'nationality' => 'CH',
            'mobile_phone' => '+41791234567',
            'email' => 'anna@example.invalid',
            'occupation' => 'Pflegefachfrau',
            'employment_status' => 'employed',
            'debt_enforcement_last_2y' => false,
            'tenant_role' => 'main_tenant',
            'terminated_by_landlord' => false,
            'landlord_name' => 'Verwaltung AG',
        ], $attributes));
    }

    private function names($response): array
    {
        return collect($response->assertOk()->json('data'))->pluck('name')->all();
    }

    public function testListHasTheCurrentEstatesSignUpsNewestFirst()
    {
        $old = $this->application($this->eglistrasse, ['first_name' => 'Alt', 'last_name' => 'Eins'], ['submitted_at' => now()->subDays(3)]);
        $old->rooms()->attach($this->threeRooms);
        $this->application($this->eglistrasse, ['first_name' => 'Neu', 'last_name' => 'Zwei'], ['submitted_at' => now()->subDay()], ['first_name' => 'Luca', 'last_name' => 'Rossi']);
        $this->application($this->otherEstate(), ['first_name' => 'Andere', 'last_name' => 'Siedlung']);

        $response = $this->getJson('/api/applications');
        $this->assertSame(['Neu Zwei', 'Alt Eins'], $this->names($response));
        $response->assertJsonPath('data.0.co_name', 'Luca Rossi')
            ->assertJsonPath('data.0.phone', '+41 79 123 45 67')
            ->assertJsonPath('data.0.max_gross_rent_label', "2'400")
            ->assertJsonPath('data.0.earliest_move_in_label', '01.10.2027')
            ->assertJsonPath('data.1.rooms', $this->threeRooms->abbreviation)
            ->assertJsonPath('data.1.co_name', null);
    }

    public function testSearchMatchesEitherPerson()
    {
        $this->application($this->eglistrasse, ['first_name' => 'Anna', 'last_name' => 'Muster', 'email' => 'anna@example.invalid', 'mobile_phone' => '+41791234567'], [], ['first_name' => 'Luca', 'last_name' => 'Rossi', 'email' => 'luca@example.invalid', 'mobile_phone' => '+41787654321']);
        $this->application($this->eglistrasse, ['first_name' => 'Erika', 'last_name' => 'Beispiel', 'email' => 'erika@example.invalid', 'mobile_phone' => '+41761112233']);

        $this->assertSame(['Anna Muster'], $this->names($this->getJson('/api/applications/Must')));
        $this->assertSame(['Anna Muster'], $this->names($this->getJson('/api/applications/Rossi')));
        $this->assertSame(['Erika Beispiel'], $this->names($this->getJson('/api/applications/erika@')));
        $this->assertSame(['Anna Muster'], $this->names($this->getJson('/api/applications/079 123 45')));
        $this->assertSame(['Anna Muster'], $this->names($this->getJson('/api/applications/078 765')));
        $this->assertSame([], $this->names($this->getJson('/api/applications/niemand')));
    }

    public function testDetailHasAllDataAsLabelledRows()
    {
        $application = $this->application($this->eglistrasse, ['termination_reason' => 'Ersatzneubau', 'terminated_by_landlord' => true], [
            'total_persons' => 3, 'adults_count' => 2, 'children_count' => 1, 'all_children_live_constantly' => true,
            'has_pets' => true, 'pets_description' => 'Eine Katze', 'has_car' => true, 'car_count' => 1, 'needs_parking' => false,
            'exteriors' => ['balcony', 'unknown'], 'remarks' => 'Gerne ruhig.',
        ], ['salutation' => 'herr', 'first_name' => 'Luca', 'last_name' => 'Rossi', 'same_address_as_main' => true, 'relationship_to_main' => 'spouse', 'nationality' => 'IT', 'residence_permit' => 'C', 'employer_name' => 'Spital', 'employer_workload_percent' => 80, 'employer_income_bracket' => '70k_80k']);
        $application->rooms()->attach($this->threeRooms);
        $application->floors()->attach($this->firstFloor);
        $application->children()->create(['position' => 1, 'birth_year' => 2020]);

        $data = $this->getJson("/api/application/{$application->uuid}")->assertOk()->json('data');
        $rows = fn (array $rows) => collect($rows)->pluck('value', 'label')->all();

        $this->assertSame('Anna Muster', $data['name']);
        $wish = $rows($data['wish']);
        $this->assertSame('CHF 2\'400', $wish['Max. Bruttomiete']);
        $this->assertSame($this->threeRooms->abbreviation . ' Zimmer', $wish['Zimmer']);
        $this->assertSame($this->firstFloor->description, $wish['Geschosse']);
        $this->assertSame('Balkon, unknown', $wish['Aussenraum']);
        $household = $rows($data['household']);
        $this->assertSame('2020', $household['Jahrgänge Kinder']);
        $this->assertSame('Eine Katze', $household['Haustiere']);
        $this->assertSame('Nein', $household['Parkplatz gewünscht']);
        $this->assertSame('Gerne ruhig.', $data['remarks']);

        [$main, $co] = $data['applicants'];
        $this->assertSame('Hauptperson', $main['title']);
        $this->assertSame('Rötelstrasse 12, 8006 Zürich', $rows($main['person'])['Adresse']);
        $this->assertSame('Ersatzneubau', $rows($main['housing'])['Kündigungsgrund']);
        $this->assertArrayNotHasKey('Arbeitgeber', $rows($main['work']));
        $this->assertSame('Zweite Person', $co['title']);
        $this->assertSame('wie Hauptperson', $rows($co['person'])['Adresse']);
        $this->assertSame('Ehepartner*in', $rows($co['person'])['Beziehung']);
        $this->assertSame('C', $rows($co['person'])['Aufenthaltsbewilligung']);
        $this->assertSame('80 %', $rows($co['work'])['Pensum']);
    }

    public function testDetailOnlyOfTheCurrentEstate()
    {
        $other = $this->application($this->otherEstate());

        $this->getJson("/api/application/{$other->uuid}")->assertNotFound();
        $this->getJson('/api/application/' . Str::uuid())->assertNotFound();
    }

    public function testGuestsGetNothing()
    {
        $application = $this->application($this->eglistrasse);
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/applications')->assertUnauthorized();
        $this->getJson("/api/application/{$application->uuid}")->assertUnauthorized();
    }

    public function testMatchingFitsRoomFloorRentExteriorAndMoveIn()
    {
        $twoRooms = $this->room($this->eglistrasse, ['description' => '2.5-Zimmerwohnung', 'abbreviation' => '2.5']);
        $ground = $this->floor($this->eglistrasse, ['description' => 'Erdgeschoss', 'abbreviation' => 'EG']);
        // 3.5 on the 1st floor, CHF 1700, balcony, free from 1.10.2027
        $flat = $this->flat(['number' => '1.01', 'available_at' => '2027-10-01']);
        $other = $this->apartment($this->house, $ground, $twoRooms, ['number' => '0.01', 'rent_gross' => '1200', 'size_balcony' => 0, 'size_patio' => 10]);

        $wish = function (string $name, array $attributes = [], ?array $rooms = null, ?array $floors = null) {
            $application = $this->application($this->eglistrasse, ['first_name' => $name, 'last_name' => 'Test'], $attributes + ['max_gross_rent' => 2000, 'exteriors' => [], 'earliest_move_in' => '2027-07-01']);
            $application->rooms()->attach($rooms ?? [$this->threeRooms->id]);
            $application->floors()->attach($floors ?? [$this->firstFloor->id]);
            return $application;
        };
        $wish('Passt');
        $wish('Balkon', ['exteriors' => ['balcony', 'loggia']]);
        $wish('Beide', [], [$this->threeRooms->id, $twoRooms->id], [$this->firstFloor->id, $ground->id]);
        $wish('Zimmer', [], [$twoRooms->id]);
        $wish('Geschoss', [], null, [$ground->id]);
        $wish('Teuer', ['max_gross_rent' => 1600]);
        $wish('Sitzplatz', ['exteriors' => ['patio']]);
        $wish('Spaeter', ['earliest_move_in' => '2027-12-01']);
        $wish('Andere', [], null, null)->update(['estate_id' => $this->otherEstate()->id]);

        $response = $this->postJson('/api/applications/matching', ['items' => [$flat->uuid]]);
        $this->assertEqualsCanonicalizing(['Passt Test', 'Balkon Test', 'Beide Test'], $this->names($response));
        $response->assertJsonPath('data.0.fitting', ['1.01']);

        // Both apartments: the second fits «Beide» (and nobody else's wish)
        $response = $this->postJson('/api/applications/matching', ['items' => [$flat->uuid, $other->uuid]]);
        $beide = collect($response->json('data'))->firstWhere('name', 'Beide Test');
        $this->assertSame(['0.01', '1.01'], $beide['fitting']);

        $this->assertSame([], $this->names($this->postJson('/api/applications/matching', ['items' => []])));
    }

    public function testAnOfferRemembersThePickedSignUp()
    {
        $application = $this->application($this->eglistrasse);
        $flat = $this->flat();
        $payload = fn (array $candidate) => [
            'candidates' => [$candidate + ['salutation' => 'Frau', 'firstname' => 'Anna', 'name' => 'Muster', 'email' => 'anna@example.invalid']],
            'items' => [$flat->uuid],
        ];

        $this->postJson('/api/collection', $payload(['application' => $application->uuid]))->assertOk();
        $collection = \App\Models\Collection::latest('id')->first();
        $this->assertSame($application->id, $collection->application_id);

        // The edit form gets it back and keeps it
        $this->getJson("/api/collection/{$collection->uuid}")->assertJsonPath('application.uuid', $application->uuid);
        $this->putJson("/api/collection/{$collection->uuid}", $payload(['application' => $application->uuid]))->assertOk();
        $this->assertSame($application->id, \App\Models\Collection::latest('id')->first()->application_id);

        // Hand-typed: none
        $this->postJson('/api/collection', $payload([]))->assertOk();
        $this->assertNull(\App\Models\Collection::latest('id')->first()->application_id);

        $this->getJson('/api/applications')->assertJsonPath('data.0.offers_count', 1);
        $this->getJson("/api/application/{$application->uuid}")
            ->assertJsonPath('data.offers.0.apartment', '1.01 / 1. OG links');
    }

    public function testAnOfferOnlyLinksASignUpOfItsEstate()
    {
        $other = $this->application($this->otherEstate());

        $this->postJson('/api/collection', [
            'candidates' => [['salutation' => 'Frau', 'firstname' => 'Anna', 'name' => 'Muster', 'email' => 'anna@example.invalid', 'application' => $other->uuid]],
            'items' => [$this->flat()->uuid],
        ])->assertStatus(422)->assertJsonValidationErrors('candidates.0.application');
    }
}
