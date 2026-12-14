<?php
namespace App\Http\Resources;
use App\Enums\EmploymentStatus;
use App\Enums\IncomeBracket;
use App\Enums\MaritalStatus;
use App\Enums\Nationality;
use App\Enums\RelationshipToMain;
use App\Enums\ResidencePermit;
use App\Enums\Salutation;
use App\Enums\TenantRole;
use App\Models\Applicant;
use App\Support\ApplicationFormat as F;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A sign-up with all its data, as labelled rows per section: the admin
 * shows them as they come. Empty values are left out.
 */

class ApplicationResource extends JsonResource
{
  public function toArray($request)
  {
    $main = $this->applicants->firstWhere('role', Applicant::MAIN);
    $exteriors = $this->estate->setting('exteriors') ?? [];

    return [
      'uuid' => $this->uuid,
      'name' => $main ? trim("{$main->first_name} {$main->last_name}") : '',
      'submitted_on' => $this->submitted_at->format('d.m.Y, H:i'),
      'wish' => $this->rows([
        'Bezug ab' => F::date($this->earliest_move_in),
        'Max. Bruttomiete' => 'CHF ' . F::money($this->max_gross_rent),
        'Zimmer' => $this->rooms->isEmpty() ? null : $this->rooms->sortBy('order')->pluck('abbreviation')->implode(', ') . ' Zimmer',
        'Geschosse' => $this->floors->sortBy('order')->pluck('description')->implode(', '),
        'Aussenraum' => collect($this->exteriors)->map(fn ($key) => $exteriors[$key] ?? $key)->implode(', '),
        'Wohngemeinschaft' => F::yesNo($this->shares_apartment),
      ]),
      'household' => $this->rows([
        'Personen' => $this->total_persons,
        'Erwachsene' => $this->adults_count,
        'Kinder' => $this->children_count ?: null,
        'Jahrgänge Kinder' => $this->children->pluck('birth_year')->implode(', '),
        'Kinder immer im Haushalt' => $this->children_count ? F::yesNo($this->all_children_live_constantly) : null,
        'Haustiere' => $this->has_pets ? ($this->pets_description ?: 'Ja') : 'Nein',
        'Autos' => $this->has_car ? (string) $this->car_count : 'Nein',
        'Parkplatz gewünscht' => $this->has_car ? F::yesNo($this->needs_parking) : null,
      ]),
      'remarks' => $this->remarks,
      'offers' => $this->collections->sortByDesc('id')->flatMap(fn ($collection) => $collection->items->map(fn ($item) => [
        'uuid' => $item->uuid,
        'apartment_uuid' => $item->apartment?->uuid,
        'apartment' => $item->apartment ? "{$item->apartment->number} / {$item->apartment->description}" : '–',
        'sent_at' => $item->sent_at?->format('d.m.Y'),
        'reply' => $item->replied_at ? ($item->accepted == 1 ? 'interessiert' : 'kein Interesse') : null,
      ]))->values(),
      'applicants' => $this->applicants->map(fn (Applicant $applicant) => $this->applicant($applicant))->values(),
    ];
  }

  protected function applicant(Applicant $a): array
  {
    $isMain = $a->role === Applicant::MAIN;
    $address = $a->same_address_as_main
      ? 'wie Hauptperson'
      : trim(trim("{$a->street} {$a->street_number}") . ', ' . trim("{$a->postal_code} {$a->city}"), ', ');

    return [
      'title' => $isMain ? 'Hauptperson' : 'Zweite Person',
      'name' => trim("{$a->first_name} {$a->last_name}"),
      'person' => $this->rows([
        'Anrede' => F::label(Salutation::class, $a->salutation),
        'Vorname' => $a->first_name,
        'Name' => $a->last_name,
        'Beziehung' => F::label(RelationshipToMain::class, $a->relationship_to_main),
        'Adresse' => $address,
        'E-Mail' => $a->email,
        'Mobile' => F::phone($a->mobile_phone),
        'Festnetz' => F::phone($a->landline_phone),
        'Geburtsdatum' => F::date($a->birth_date),
        'Zivilstand' => F::label(MaritalStatus::class, $a->marital_status),
        'Nationalität' => F::label(Nationality::class, $a->nationality),
        'Heimatort' => $a->place_of_origin,
        'Aufenthaltsbewilligung' => F::label(ResidencePermit::class, $a->residence_permit),
        'In der Schweiz seit' => F::date($a->swiss_residence_since),
        'Betreibungen (2 Jahre)' => F::yesNo($a->debt_enforcement_last_2y),
      ]),
      'work' => $this->rows([
        'Beruf' => $a->occupation,
        'Erwerbsstatus' => F::label(EmploymentStatus::class, $a->employment_status),
        'Arbeitgeber' => $a->employer_name,
        'Pensum' => $a->employer_workload_percent ? "{$a->employer_workload_percent} %" : null,
        'Jahreseinkommen' => F::label(IncomeBracket::class, $a->employer_income_bracket),
      ]),
      'housing' => $this->rows([
        'Mietverhältnis' => F::label(TenantRole::class, $a->tenant_role),
        'Vermieter*in' => $a->landlord_name,
        'Kontaktperson' => $a->landlord_contact_person,
        'Telefon Vermieter*in' => F::phone($a->landlord_phone),
        'Gekündigt durch Vermieter*in' => F::yesNo($a->terminated_by_landlord),
        'Kündigungsgrund' => $a->terminated_by_landlord ? $a->termination_reason : null,
      ]),
    ];
  }

  /**
   * [label => value] as [{label, value}], without empty values
   */
  protected function rows(array $rows): array
  {
    return collect($rows)
      ->reject(fn ($value) => $value === null || $value === '')
      ->map(fn ($value, $label) => ['label' => $label, 'value' => (string) $value])
      ->values()
      ->all();
  }
}
