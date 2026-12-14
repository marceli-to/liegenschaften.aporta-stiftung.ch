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

  public function rooms()
  {
    return $this->belongsToMany(Room::class);
  }

  public function floors()
  {
    return $this->belongsToMany(Floor::class);
  }
}
