<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApplicationStoreRequest;
use App\Models\Applicant;
use App\Models\Application;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Sign-ups from the estate websites (server to server, bearer key)
 */

class ApplicationController extends Controller
{
  /**
   * Store a sign-up. Idempotent: a repeated submission_id (the website's
   * retry) returns the stored one with 200 instead of 201.
   */
  public function store(ApplicationStoreRequest $request): JsonResponse
  {
    $data = $request->validated();

    $application = Application::withTrashed()->where('submission_id', $data['submission_id'])->first();
    if (!$application)
    {
      try
      {
        $application = DB::transaction(fn () => $this->create($data, $request->estate()->id));
      }
      catch (QueryException $e)
      {
        // Two retries at once: the other one stored it
        $application = Application::withTrashed()->where('submission_id', $data['submission_id'])->first();
        if (!$application)
        {
          throw $e;
        }
      }
    }

    return response()->json(['data' => ['uuid' => $application->uuid]], $application->wasRecentlyCreated ? 201 : 200);
  }

  protected function create(array $data, int $estateId): Application
  {
    $wish = $data['housing_wish'];
    $household = $data['household_info'];
    $hasCar = $household['has_car'];

    $application = Application::create([
      'uuid' => (string) Str::uuid(),
      'estate_id' => $estateId,
      'shares_apartment' => $data['shares_apartment'],
      'earliest_move_in' => $wish['earliest_move_in'],
      'max_gross_rent' => $wish['max_gross_rent'],
      'exteriors' => array_values($wish['exteriors']),
      'total_persons' => $household['total_persons'],
      'adults_count' => $household['adults_count'],
      'children_count' => $household['children_count'],
      'all_children_live_constantly' => $household['children_count'] > 0 ? ($household['all_children_live_constantly'] ?? null) : null,
      'has_pets' => $household['has_pets'],
      'pets_description' => $household['has_pets'] ? ($household['pets_description'] ?? null) : null,
      'has_car' => $hasCar,
      'car_count' => $hasCar ? ($household['car_count'] ?? null) : null,
      'needs_parking' => $hasCar ? ($household['needs_parking'] ?? null) : null,
      'remarks' => $household['remarks'] ?? null,
      'submission_id' => $data['submission_id'],
      'submitted_ip' => $data['submitted_meta']['ip'],
      'submitted_user_agent' => $data['submitted_meta']['user_agent'],
      'submitted_at' => $data['submitted_meta']['submitted_at'],
    ]);

    $application->rooms()->attach($wish['rooms']);
    $application->floors()->attach($wish['floors']);

    $this->applicant($application, $data['main_applicant'], Applicant::MAIN, 1);
    if (!empty($data['co_applicant']))
    {
      $this->applicant($application, $data['co_applicant'], Applicant::CO, 2);
    }

    foreach ($data['children'] as $child)
    {
      $application->children()->create(['position' => $child['position'], 'birth_year' => $child['birth_year']]);
    }

    return $application;
  }

  protected function applicant(Application $application, array $person, string $role, int $position): void
  {
    $employer = $person['employer'] ?? null;
    $housing = $person['current_housing'];
    $isCo = $role === Applicant::CO;
    $ownAddress = !$isCo || !$person['same_address_as_main'];

    $application->applicants()->create([
      'role' => $role,
      'position' => $position,
      'salutation' => $person['salutation'],
      'first_name' => $person['first_name'],
      'last_name' => $person['last_name'],
      'street' => $ownAddress ? $person['street'] : null,
      'street_number' => $ownAddress ? ($person['street_number'] ?? null) : null,
      'postal_code' => $ownAddress ? $person['postal_code'] : null,
      'city' => $ownAddress ? $person['city'] : null,
      'same_address_as_main' => $isCo ? $person['same_address_as_main'] : null,
      'relationship_to_main' => $isCo ? $person['relationship_to_main'] : null,
      'birth_date' => $person['birth_date'],
      'marital_status' => $person['marital_status'],
      'nationality' => $person['nationality'],
      'place_of_origin' => $person['nationality'] === 'CH' ? ($person['place_of_origin'] ?? null) : null,
      'residence_permit' => $person['nationality'] !== 'CH' ? ($person['residence_permit'] ?? null) : null,
      'swiss_residence_since' => $person['nationality'] !== 'CH' ? ($person['swiss_residence_since'] ?? null) : null,
      'mobile_phone' => $person['mobile_phone'],
      'landline_phone' => $person['landline_phone'] ?? null,
      'email' => mb_strtolower($person['email']),
      'occupation' => $person['occupation'],
      'employment_status' => $person['employment_status'],
      'debt_enforcement_last_2y' => $person['debt_enforcement_last_2y'],
      'employer_name' => $employer['name'] ?? null,
      'employer_workload_percent' => $employer['workload_percent'] ?? null,
      'employer_income_bracket' => $employer['annual_income_bracket'] ?? null,
      'tenant_role' => $housing['tenant_role'],
      'terminated_by_landlord' => $housing['terminated_by_landlord'],
      'termination_reason' => $housing['terminated_by_landlord'] ? ($housing['termination_reason'] ?? null) : null,
      'landlord_name' => $housing['landlord_name'],
      'landlord_contact_person' => $housing['landlord_contact_person'] ?? null,
      'landlord_phone' => $housing['landlord_phone'] ?? null,
    ]);
  }
}
