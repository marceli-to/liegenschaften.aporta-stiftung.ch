<?php
namespace App\Http\Controllers\Api\V1;
use App\Enums\EmploymentStatus;
use App\Enums\IncomeBracket;
use App\Enums\LabeledEnum;
use App\Enums\MaritalStatus;
use App\Enums\Nationality;
use App\Enums\RelationshipToMain;
use App\Enums\ResidencePermit;
use App\Enums\Salutation;
use App\Enums\TenantRole;
use App\Http\Controllers\Controller;
use App\Models\Estate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The choices of the sign-up form, as `{ slug, label, sort_order, active }`
 * like interessenten.aporta-stiftung.ch, plus the estate's rooms, floors
 * (slug = id) and exteriors (slug = settings key)
 */

class LookupController extends Controller
{
  public function show(Request $request): JsonResponse
  {
    $key = $request->query('estate');
    $estate = is_string($key) && array_key_exists($key, config('estates.estates'))
      ? Estate::where('domain', $key)->first()
      : null;
    abort_if(!$estate, 404, 'Unknown estate.');

    return response()->json([
      'salutations' => $this->fromEnum(Salutation::class),
      'marital_statuses' => $this->fromEnum(MaritalStatus::class),
      'employment_statuses' => $this->fromEnum(EmploymentStatus::class),
      'residence_permits' => $this->fromEnum(ResidencePermit::class),
      'relationships' => $this->fromEnum(RelationshipToMain::class),
      'tenant_roles' => $this->fromEnum(TenantRole::class),
      'income_brackets' => $this->fromEnum(IncomeBracket::class),
      'nationalities' => $this->fromEnum(Nationality::class),
      'rooms' => $this->fromModels($estate->rooms()->orderBy('rooms.order')->orderBy('rooms.id')->get()),
      'floors' => $this->fromModels($estate->floors()->orderBy('floors.order')->orderBy('floors.id')->get()),
      'exteriors' => collect($estate->setting('exteriors') ?? [])
        ->map(fn ($label, $slug) => ['slug' => $slug, 'label' => $label])
        ->values()
        ->map(fn ($item, $i) => $item + ['sort_order' => $i + 1, 'active' => true]),
      'max_gross_rent' => $estate->setting('max_gross_rent') ?? ['min' => 500, 'max' => 5000],
    ])->header('Cache-Control', 'public, max-age=300');
  }

  /**
   * @param class-string<LabeledEnum> $enum
   */
  protected function fromEnum(string $enum): array
  {
    return collect($enum::cases())
      ->sortBy(fn (LabeledEnum $case) => $case->sortOrder())
      ->map(fn (LabeledEnum $case) => [
        'slug' => $case->value,
        'label' => $case->label(),
        'sort_order' => $case->sortOrder(),
        'active' => $case->active(),
      ])
      ->values()
      ->all();
  }

  protected function fromModels($models): array
  {
    return $models->map(fn ($model) => [
      'slug' => (string) $model->id,
      'label' => $model->description,
      'sort_order' => (int) $model->order,
      'active' => (bool) $model->publish,
    ])->values()->all();
  }
}
