<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A sign-up (Anmeldung) from an estate's website
 */

class Application extends Model
{
  use SoftDeletes;

  protected $guarded = ['id'];

  protected $casts = [
    'shares_apartment' => 'boolean',
    'earliest_move_in' => 'date',
    'max_gross_rent' => 'decimal:2',
    'exteriors' => 'array',
    'all_children_live_constantly' => 'boolean',
    'has_pets' => 'boolean',
    'has_car' => 'boolean',
    'needs_parking' => 'boolean',
    'submitted_at' => 'datetime',
  ];

  public function estate()
  {
    return $this->belongsTo(Estate::class);
  }

  public function applicants()
  {
    return $this->hasMany(Applicant::class)->orderBy('position');
  }

  public function mainApplicant()
  {
    return $this->hasOne(Applicant::class)->where('role', Applicant::MAIN);
  }

  public function coApplicant()
  {
    return $this->hasOne(Applicant::class)->where('role', Applicant::CO);
  }

  public function children()
  {
    return $this->hasMany(ApplicationChild::class)->orderBy('position');
  }

  /**
   * The offers sent to this sign-up
   */
  public function collections()
  {
    return $this->hasMany(Collection::class);
  }

  /**
   * Whether an apartment fits the wishes: room, floor and (if any were
   * chosen) an exterior, gross rent within the max., free by the move-in
   * date. Needs rooms and floors loaded. Raw values: the apartment shows
   * empty sizes as «–».
   */
  public function fits(Apartment $apartment): bool
  {
    if (!$this->rooms->contains('id', $apartment->room_id) || !$this->floors->contains('id', $apartment->floor_id))
    {
      return false;
    }
    if ((float) $apartment->getRawOriginal('rent_gross') > 0 && (float) $apartment->getRawOriginal('rent_gross') > (float) $this->max_gross_rent)
    {
      return false;
    }
    if ($this->exteriors && !collect($this->exteriors)->contains(fn ($key) => (float) $apartment->getRawOriginal('size_' . $key) > 0))
    {
      return false;
    }
    if ($apartment->available_at && $this->earliest_move_in->gt($apartment->available_at))
    {
      return false;
    }
    return true;
  }

  public function rooms()
  {
    return $this->belongsToMany(Room::class);
  }

  public function floors()
  {
    return $this->belongsToMany(Floor::class);
  }
}
