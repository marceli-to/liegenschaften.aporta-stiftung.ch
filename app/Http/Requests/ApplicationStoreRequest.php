<?php
namespace App\Http\Requests;
use App\Enums\EmploymentStatus;
use App\Enums\IncomeBracket;
use App\Enums\MaritalStatus;
use App\Enums\Nationality;
use App\Enums\RelationshipToMain;
use App\Enums\ResidencePermit;
use App\Enums\Salutation;
use App\Enums\TenantRole;
use App\Models\Estate;
use App\Support\PhoneNormalizer;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A sign-up from an estate's website. The payload of interessenten.aporta-stiftung.ch
 * (POST /api/v1/applications), with the estate and its own rooms, floors and
 * exteriors as the housing wish instead of districts.
 */

class ApplicationStoreRequest extends FormRequest
{
  protected ?Estate $estateModel = null;

  public function authorize(): bool
  {
    return true;
  }

  protected function prepareForValidation(): void
  {
    $data = $this->all();
    foreach (['main_applicant', 'co_applicant'] as $key)
    {
      if (isset($data[$key]) && is_array($data[$key]))
      {
        $data[$key] = $this->normalizePhones($data[$key]);
      }
    }
    $this->replace($data);
  }

  /**
   * The estate the sign-up is for (null if unknown)
   */
  public function estate(): ?Estate
  {
    $key = $this->input('estate');
    if (!is_string($key) || !array_key_exists($key, config('estates.estates')))
    {
      return null;
    }
    if ($this->estateModel?->domain !== $key)
    {
      $this->estateModel = Estate::where('domain', $key)->first();
    }
    return $this->estateModel;
  }

  public function rules(): array
  {
    $estate = $this->estate();
    $roomIds = $estate ? $estate->rooms()->pluck('rooms.id')->all() : [];
    $floorIds = $estate ? $estate->floors()->pluck('floors.id')->all() : [];
    $exteriors = $estate ? array_keys($estate->setting('exteriors') ?? []) : [];
    $rent = $estate?->setting('max_gross_rent') ?? ['min' => 500, 'max' => 5000];

    return array_merge(
      [
        'submission_id' => ['required', 'string', 'between:16,48', $this->submissionIdRule()],
        'submitted_meta' => ['required', 'array'],
        'submitted_meta.ip' => ['required', 'ip'],
        'submitted_meta.user_agent' => ['required', 'string', 'max:512'],
        'submitted_meta.submitted_at' => ['required', 'date', 'before_or_equal:' . now()->addMinutes(5)->toIso8601String()],

        'estate' => ['required', 'string', function (string $attribute, mixed $value, Closure $fail) use ($estate) {
          if (!$estate)
          {
            $fail('Unbekannte Liegenschaft.');
          }
        }],

        'shares_apartment' => ['required', 'boolean'],

        'housing_wish' => ['required', 'array'],
        'housing_wish.earliest_move_in' => ['required', 'date'],
        'housing_wish.max_gross_rent' => ['required', 'numeric', 'min:' . $rent['min'], 'max:' . $rent['max']],
        'housing_wish.rooms' => ['required', 'array', 'min:1'],
        'housing_wish.rooms.*' => ['integer', 'distinct', Rule::in($roomIds)],
        'housing_wish.floors' => ['required', 'array', 'min:1'],
        'housing_wish.floors.*' => ['integer', 'distinct', Rule::in($floorIds)],
        'housing_wish.exteriors' => ['present', 'array'],
        'housing_wish.exteriors.*' => ['string', 'distinct', Rule::in($exteriors)],

        'household_info' => ['required', 'array'],
        'household_info.total_persons' => ['required', 'integer', 'min:1', 'max:20'],
        'household_info.adults_count' => ['required', 'integer', 'min:1', 'max:20'],
        'household_info.children_count' => ['required', 'integer', 'min:0', 'max:20'],
        'household_info.all_children_live_constantly' => ['nullable', 'boolean', 'required_unless:household_info.children_count,0'],
        'household_info.has_pets' => ['required', 'boolean'],
        'household_info.pets_description' => ['nullable', 'string', 'max:200', 'required_if:household_info.has_pets,true'],
        'household_info.has_car' => ['required', 'boolean'],
        'household_info.car_count' => ['nullable', 'required_if:household_info.has_car,true', 'integer', 'min:1', 'max:20'],
        'household_info.needs_parking' => ['nullable', 'required_if:household_info.has_car,true', 'boolean'],
        'household_info.remarks' => ['nullable', 'string', 'max:5000'],

        'children' => ['present', 'array'],
        'children.*.position' => ['required', 'integer', 'min:1', 'distinct'],
        'children.*.birth_year' => ['required', 'integer', 'min:1900', 'max:' . (int) date('Y')],
      ],
      $this->applicantRules('main_applicant', isMain: true),
      $this->applicantRules('co_applicant', isMain: false),
    );
  }

  public function withValidator(Validator $validator): void
  {
    $validator->after(function (Validator $validator) {
      $data = $validator->getData();
      $total = $data['household_info']['total_persons'] ?? null;
      $adults = $data['household_info']['adults_count'] ?? null;
      $children = $data['household_info']['children_count'] ?? null;

      if (is_int($total) && is_int($adults) && is_int($children) && $total !== $adults + $children)
      {
        $validator->errors()->add('household_info.total_persons', 'total_persons muss gleich adults_count + children_count sein.');
      }

      if (is_int($children) && is_array($data['children'] ?? null) && count($data['children']) !== $children)
      {
        $validator->errors()->add('children', "children muss genau {$children} Einträge enthalten.");
      }
    });
  }

  /**
   * Rules of a person: the main applicant (required) or the second person
   * (optional block; its fields required once it is there)
   */
  protected function applicantRules(string $prefix, bool $isMain): array
  {
    $required = $isMain ? 'required' : 'required_with:' . $prefix;

    $rules = [
      $prefix => $isMain ? ['required', 'array'] : ['nullable', 'array'],

      "$prefix.salutation" => [$required, 'string', Rule::enum(Salutation::class)],
      "$prefix.first_name" => [$required, 'string', 'max:100'],
      "$prefix.last_name" => [$required, 'string', 'max:100'],
      "$prefix.birth_date" => [$required, 'date', 'before_or_equal:' . now()->subYears(16)->toDateString()],
      "$prefix.marital_status" => [$required, 'string', Rule::enum(MaritalStatus::class)],
      "$prefix.nationality" => [$required, 'string', Rule::enum(Nationality::class)],
      "$prefix.place_of_origin" => ['nullable', 'string', 'max:100', "required_if:$prefix.nationality,CH"],
      "$prefix.residence_permit" => array_merge($this->nonSwissRequired($prefix), ['nullable', 'string', Rule::enum(ResidencePermit::class)]),
      "$prefix.swiss_residence_since" => array_merge($this->nonSwissRequired($prefix), ['nullable', 'date']),
      "$prefix.mobile_phone" => [$required, 'string', 'max:30', $this->phoneRule()],
      "$prefix.landline_phone" => ['nullable', 'string', 'max:30', $this->phoneRule()],
      "$prefix.email" => [$required, 'email', 'max:255'],
      "$prefix.occupation" => [$required, 'string', 'max:200'],
      "$prefix.employment_status" => [$required, 'string', Rule::enum(EmploymentStatus::class)],
      "$prefix.debt_enforcement_last_2y" => [$required, 'boolean'],

      "$prefix.employer" => ['nullable', 'array', "required_if:$prefix.employment_status,employed"],
      "$prefix.employer.name" => ["required_with:$prefix.employer", 'string', 'max:200'],
      "$prefix.employer.workload_percent" => ["required_with:$prefix.employer", 'integer', 'min:1', 'max:100'],
      "$prefix.employer.annual_income_bracket" => ["required_with:$prefix.employer", 'string', Rule::enum(IncomeBracket::class)],

      "$prefix.current_housing" => [$required, 'array'],
      "$prefix.current_housing.tenant_role" => [$required, 'string', Rule::enum(TenantRole::class)],
      "$prefix.current_housing.terminated_by_landlord" => [$required, 'boolean'],
      "$prefix.current_housing.termination_reason" => ['nullable', 'string', 'max:1000', "required_if:$prefix.current_housing.terminated_by_landlord,true"],
      "$prefix.current_housing.landlord_name" => [$required, 'string', 'max:200'],
      "$prefix.current_housing.landlord_contact_person" => ['nullable', 'string', 'max:200'],
      "$prefix.current_housing.landlord_phone" => ['nullable', 'string', 'max:30', $this->phoneRule()],
    ];

    if ($isMain)
    {
      $rules["$prefix.street"] = ['required', 'string', 'max:200'];
      $rules["$prefix.street_number"] = ['nullable', 'string', 'max:20'];
      $rules["$prefix.postal_code"] = ['required', 'string', 'max:10'];
      $rules["$prefix.city"] = ['required', 'string', 'max:100'];
    }
    else
    {
      $rules["$prefix.relationship_to_main"] = [$required, 'string', Rule::enum(RelationshipToMain::class)];
      $rules["$prefix.same_address_as_main"] = [$required, 'boolean'];
      $rules["$prefix.street"] = ['nullable', 'string', 'max:200', "required_if:$prefix.same_address_as_main,false"];
      $rules["$prefix.street_number"] = ['nullable', 'string', 'max:20'];
      $rules["$prefix.postal_code"] = ['nullable', 'string', 'max:10', "required_if:$prefix.same_address_as_main,false"];
      $rules["$prefix.city"] = ['nullable', 'string', 'max:100', "required_if:$prefix.same_address_as_main,false"];
    }

    return $rules;
  }

  /**
   * Residence permit and «in der Schweiz seit» are required for a person
   * who is there and not Swiss
   */
  protected function nonSwissRequired(string $prefix): array
  {
    $nationality = $this->input("$prefix.nationality");
    return $this->input($prefix) !== null && is_string($nationality) && $nationality !== 'CH' ? ['required'] : [];
  }

  protected function phoneRule(): Closure
  {
    return function (string $attribute, mixed $value, Closure $fail) {
      if ($value !== null && $value !== '' && !app(PhoneNormalizer::class)->isValid((string) $value))
      {
        $fail('Das Feld :attribute enthält keine gültige Telefonnummer.');
      }
    };
  }

  protected function submissionIdRule(): Closure
  {
    return function (string $attribute, mixed $value, Closure $fail) {
      $isUlid = is_string($value) && preg_match('/^[0-9A-HJKMNP-TV-Z]{26}$/i', $value);
      $isUuid = is_string($value) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value);
      if (!$isUlid && !$isUuid)
      {
        $fail('submission_id muss eine ULID oder UUID v4 sein.');
      }
    };
  }

  protected function normalizePhones(array $applicant): array
  {
    $normalizer = app(PhoneNormalizer::class);
    foreach (['mobile_phone', 'landline_phone'] as $field)
    {
      if (isset($applicant[$field]) && is_string($applicant[$field]))
      {
        $applicant[$field] = $normalizer->normalize($applicant[$field]);
      }
    }
    if (isset($applicant['current_housing']['landlord_phone']) && is_string($applicant['current_housing']['landlord_phone']))
    {
      $applicant['current_housing']['landlord_phone'] = $normalizer->normalize($applicant['current_housing']['landlord_phone']);
    }
    return $applicant;
  }
}
