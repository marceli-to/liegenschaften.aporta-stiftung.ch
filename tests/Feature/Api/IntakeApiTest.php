<?php

namespace Tests\Feature\Api;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Estate;
use App\Models\Floor;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Sign-ups from the estate websites: POST /api/v1/applications (bearer key)
 * and the form's choices, GET /api/v1/lookups
 */
class IntakeApiTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'test-intake-key-0123456789';

    protected Estate $koro;
    protected Room $twoRooms;
    protected Room $threeRooms;
    protected Floor $basement;
    protected Floor $groundFloor;
    protected Room $eglistrasseRoom;

    protected function setUp(): void
    {
        parent::setUp();
        config(['client.intake_api_key_hash' => hash('sha256', self::KEY)]);

        $this->koro = $this->estate(['domain' => 'kornhaus-roetelstrasse', 'description' => 'Kornhaus-/Rötelstrasse']);
        $this->twoRooms = $this->room($this->koro, ['description' => '2.5-Zimmerwohnung', 'abbreviation' => '2.5']);
        $this->threeRooms = $this->room($this->koro, ['description' => '3.5-Zimmerwohnung', 'abbreviation' => '3.5']);
        $this->basement = $this->floor($this->koro, ['description' => 'Untergeschoss', 'abbreviation' => 'UG', 'order' => 0]);
        $this->groundFloor = $this->floor($this->koro, ['description' => 'Erdgeschoss', 'abbreviation' => 'EG', 'order' => 1]);

        // A room of the other estate, not choosable for KORO
        $eglistrasse = $this->estate();
        $this->eglistrasseRoom = $this->room($eglistrasse, ['description' => '5.5-Zimmerwohnung', 'abbreviation' => '5.5']);
    }

    /**
     * A complete sign-up as the website sends it: a couple, one child
     */
    protected function payload(array $overrides = []): array
    {
        $payload = [
            'submission_id' => (string) Str::ulid(),
            'submitted_meta' => [
                'ip' => '85.0.123.45',
                'user_agent' => 'Mozilla/5.0 (Test)',
                'submitted_at' => now()->subMinute()->toIso8601String(),
            ],
            'estate' => 'kornhaus-roetelstrasse',
            'shares_apartment' => true,
            'housing_wish' => [
                'earliest_move_in' => '2027-10-01',
                'max_gross_rent' => '2400.00',
                'rooms' => [$this->twoRooms->id, $this->threeRooms->id],
                'floors' => [$this->groundFloor->id],
                'exteriors' => ['loggia', 'balcony'],
            ],
            'household_info' => [
                'total_persons' => 3,
                'adults_count' => 2,
                'children_count' => 1,
                'all_children_live_constantly' => true,
                'has_pets' => true,
                'pets_description' => 'Eine Katze',
                'has_car' => true,
                'car_count' => 1,
                'needs_parking' => false,
                'remarks' => 'Gerne eine ruhige Wohnung.',
            ],
            'children' => [
                ['position' => 1, 'birth_year' => 2020],
            ],
            'main_applicant' => [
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
                'place_of_origin' => 'Chur',
                'residence_permit' => null,
                'swiss_residence_since' => null,
                'mobile_phone' => '079 123 45 67',
                'landline_phone' => null,
                'email' => 'Anna.Muster@Example.invalid',
                'occupation' => 'Pflegefachfrau',
                'employment_status' => 'employed',
                'debt_enforcement_last_2y' => false,
                'employer' => [
                    'name' => 'Spital Zürich',
                    'workload_percent' => 80,
                    'annual_income_bracket' => '70k_80k',
                ],
                'current_housing' => [
                    'tenant_role' => 'main_tenant',
                    'terminated_by_landlord' => true,
                    'termination_reason' => 'Ersatzneubau',
                    'landlord_name' => 'Verwaltung AG',
                    'landlord_contact_person' => null,
                    'landlord_phone' => '044 123 45 67',
                ],
            ],
            'co_applicant' => [
                'salutation' => 'herr',
                'first_name' => 'Luca',
                'last_name' => 'Rossi',
                'relationship_to_main' => 'spouse',
                'same_address_as_main' => true,
                'street' => null,
                'postal_code' => null,
                'city' => null,
                'birth_date' => '1988-09-15',
                'marital_status' => 'married',
                'nationality' => 'IT',
                'residence_permit' => 'C',
                'swiss_residence_since' => '2012-03-01',
                'mobile_phone' => '+41 78 765 43 21',
                'email' => 'luca@example.invalid',
                'occupation' => 'Student',
                'employment_status' => 'student',
                'debt_enforcement_last_2y' => false,
                'employer' => null,
                'current_housing' => [
                    'tenant_role' => 'main_tenant',
                    'terminated_by_landlord' => false,
                    'landlord_name' => 'Verwaltung AG',
                ],
            ],
        ];

        return array_replace_recursive($payload, $overrides);
    }

    protected function submit(array $payload, ?string $key = self::KEY)
    {
        $headers = $key === null ? [] : ['Authorization' => 'Bearer ' . $key];

        return $this->postJson('/api/v1/applications', $payload, $headers);
    }

    public function testASignUpIsStoredWithItsPeopleChildrenAndWishes()
    {
        $response = $this->submit($this->payload())->assertCreated();

        $application = Application::with(['applicants', 'children', 'rooms', 'floors'])->sole();
        $response->assertExactJson(['data' => ['uuid' => $application->uuid]]);

        $this->assertSame($this->koro->id, $application->estate_id);
        $this->assertSame(['loggia', 'balcony'], $application->exteriors);
        $this->assertSame('2400.00', $application->max_gross_rent);
        $this->assertSame('2027-10-01', $application->earliest_move_in->toDateString());
        $this->assertEqualsCanonicalizing([$this->twoRooms->id, $this->threeRooms->id], $application->rooms->pluck('id')->all());
        $this->assertSame([$this->groundFloor->id], $application->floors->pluck('id')->all());
        $this->assertSame([2020], $application->children->pluck('birth_year')->all());
        $this->assertTrue($application->needs_parking === false && $application->car_count === 1);

        [$main, $co] = $application->applicants;
        $this->assertSame(Applicant::MAIN, $main->role);
        $this->assertSame('anna.muster@example.invalid', $main->email);
        $this->assertSame('+41791234567', $main->mobile_phone);
        $this->assertNull($main->landline_phone);
        $this->assertSame('+41441234567', $main->landlord_phone);
        $this->assertSame('Spital Zürich', $main->employer_name);
        $this->assertSame('70k_80k', $main->employer_income_bracket);
        $this->assertSame('Ersatzneubau', $main->termination_reason);
        $this->assertSame('Chur', $main->place_of_origin);

        $this->assertSame(Applicant::CO, $co->role);
        $this->assertTrue($co->same_address_as_main);
        $this->assertNull($co->street);
        $this->assertSame('C', $co->residence_permit);
        $this->assertSame('+41787654321', $co->mobile_phone);
        $this->assertNull($co->employer_name);
    }

    public function testARetryReturnsTheStoredSignUp()
    {
        $payload = $this->payload();
        $first = $this->submit($payload)->assertCreated()->json('data.uuid');

        $this->submit($payload)->assertOk()->assertJsonPath('data.uuid', $first);
        $this->assertSame(1, Application::count());
    }

    public function testASignUpWithoutSecondPersonOrChildren()
    {
        $payload = $this->payload([
            'shares_apartment' => false,
            'household_info' => ['total_persons' => 1, 'adults_count' => 1, 'children_count' => 0, 'all_children_live_constantly' => null, 'has_pets' => false, 'pets_description' => null, 'has_car' => false, 'car_count' => null, 'needs_parking' => null],
        ]);
        $payload['housing_wish']['exteriors'] = [];
        $payload['co_applicant'] = null;
        $payload['children'] = [];

        $this->submit($payload)->assertCreated();

        $application = Application::sole();
        $this->assertSame(1, $application->applicants()->count());
        $this->assertSame([], $application->exteriors);
        $this->assertNull($application->car_count);
    }

    public function testTheKeyIsRequired()
    {
        $this->submit($this->payload(), null)->assertUnauthorized();
        $this->submit($this->payload(), 'wrong-key')->assertForbidden();
        $this->assertSame(0, Application::count());
    }

    public function testOnlyOnTheAdminDomain()
    {
        $this->postJson('https://kornhaus-roetelstrasse.aporta-stiftung.ch/api/v1/applications', $this->payload(), ['Authorization' => 'Bearer ' . self::KEY])
            ->assertNotFound();
    }

    public function testRoomsFloorsAndExteriorsMustBeTheEstates()
    {
        $this->submit($this->payload(['housing_wish' => [
            'rooms' => [$this->eglistrasseRoom->id],
            'floors' => [999],
            'exteriors' => ['terrace'],
        ]]))->assertUnprocessable()->assertJsonValidationErrors([
            'housing_wish.rooms.0', 'housing_wish.floors.0', 'housing_wish.exteriors.0',
        ]);

        $this->submit($this->payload(['estate' => 'eglistrasse-unknown']))
            ->assertUnprocessable()->assertJsonValidationErrors(['estate']);
    }

    public function testTheHouseholdMustAddUp()
    {
        $this->submit($this->payload(['household_info' => ['total_persons' => 4]]))
            ->assertUnprocessable()->assertJsonValidationErrors(['household_info.total_persons']);

        $payload = $this->payload();
        $payload['children'] = [];
        $this->submit($payload)->assertUnprocessable()->assertJsonValidationErrors(['children']);
    }

    public function testThePeopleAreValidated()
    {
        $this->submit($this->payload(['main_applicant' => [
            'mobile_phone' => '123',
            'salutation' => 'dr',
            'employer' => null,
        ]]))->assertUnprocessable()->assertJsonValidationErrors([
            'main_applicant.mobile_phone', 'main_applicant.salutation', 'main_applicant.employer',
        ]);

        // Not Swiss: permit and «in der Schweiz seit» required
        $this->submit($this->payload(['co_applicant' => ['residence_permit' => null, 'swiss_residence_since' => null]]))
            ->assertUnprocessable()->assertJsonValidationErrors([
                'co_applicant.residence_permit', 'co_applicant.swiss_residence_since',
            ]);

        // Own address once not the main applicant's
        $this->submit($this->payload(['co_applicant' => ['same_address_as_main' => false]]))
            ->assertUnprocessable()->assertJsonValidationErrors([
                'co_applicant.street', 'co_applicant.postal_code', 'co_applicant.city',
            ]);
    }

    public function testTheMaxRentIsWithinTheEstatesLimits()
    {
        foreach (['499', '5001'] as $rent) {
            $this->submit($this->payload(['housing_wish' => ['max_gross_rent' => $rent]]))
                ->assertUnprocessable()->assertJsonValidationErrors(['housing_wish.max_gross_rent']);
        }
        foreach (['500', '5000'] as $rent) {
            $this->submit($this->payload(['housing_wish' => ['max_gross_rent' => $rent]]))->assertCreated();
        }
    }

    public function testTheSubmissionIdMustBeAUlidOrUuid()
    {
        $this->submit($this->payload(['submission_id' => 'not-a-ulid-but-long-enough']))
            ->assertUnprocessable()->assertJsonValidationErrors(['submission_id']);
    }

    public function testTheLookupsHaveTheEstatesChoices()
    {
        $response = $this->getJson('/api/v1/lookups?estate=kornhaus-roetelstrasse')->assertOk();

        $response->assertJsonPath('rooms', [
            ['slug' => (string) $this->twoRooms->id, 'label' => '2.5-Zimmerwohnung', 'sort_order' => 1, 'active' => true],
            ['slug' => (string) $this->threeRooms->id, 'label' => '3.5-Zimmerwohnung', 'sort_order' => 1, 'active' => true],
        ]);
        $response->assertJsonPath('floors.0.label', 'Untergeschoss');
        $response->assertJsonPath('floors.1.label', 'Erdgeschoss');
        $response->assertJsonPath('exteriors.*.slug', ['balcony', 'loggia', 'patio']);
        $response->assertJsonPath('max_gross_rent', ['min' => 500, 'max' => 5000]);
        $response->assertJsonPath('salutations.0', ['slug' => 'frau', 'label' => 'Frau', 'sort_order' => 1, 'active' => true]);
        foreach (['marital_statuses', 'employment_statuses', 'residence_permits', 'relationships', 'tenant_roles', 'income_brackets', 'nationalities'] as $set) {
            $this->assertNotEmpty($response->json($set), $set);
        }

        $this->getJson('/api/v1/lookups?estate=unknown')->assertNotFound();
        $this->getJson('/api/v1/lookups')->assertNotFound();
    }

    public function testTheLookupsCanBeReadFromTheWebsite()
    {
        $this->getJson('/api/v1/lookups?estate=kornhaus-roetelstrasse', ['Origin' => 'https://kornhaus-roetelstrasse.ch'])
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin');
    }
}
