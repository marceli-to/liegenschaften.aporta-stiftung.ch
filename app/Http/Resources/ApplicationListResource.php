<?php
namespace App\Http\Resources;
use App\Support\ApplicationFormat;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A row of the sign-up list: the main person and the key wishes
 */

class ApplicationListResource extends JsonResource
{
  public function toArray($request)
  {
    $main = $this->mainApplicant;
    $co = $this->coApplicant;

    return [
      'uuid' => $this->uuid,
      'submitted_at' => $this->submitted_at->format('Y-m-d H:i'),
      'submitted_on' => $this->submitted_at->format('d.m.Y'),
      'name' => $main ? trim("{$main->first_name} {$main->last_name}") : '',
      'last_name' => $main?->last_name,
      'co_name' => $co ? trim("{$co->first_name} {$co->last_name}") : null,
      'salutation' => $main?->salutation,
      'first_name' => $main?->first_name,
      'email' => $main?->email,
      'phone' => ApplicationFormat::phone($main?->mobile_phone),
      'total_persons' => $this->total_persons,
      'rooms' => $this->rooms->sortBy('order')->pluck('abbreviation')->implode(', '),
      'max_gross_rent' => (float) $this->max_gross_rent,
      'max_gross_rent_label' => ApplicationFormat::money($this->max_gross_rent),
      'earliest_move_in' => $this->earliest_move_in->format('Y-m-d'),
      'earliest_move_in_label' => $this->earliest_move_in->format('d.m.Y'),
      'offers_count' => $this->collections_count ?? null,
      'fitting' => $this->fitting ?? null,
    ];
  }
}
