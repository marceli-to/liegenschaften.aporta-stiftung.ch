<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * A person of an application: the main applicant and an optional second
 * person, each with their employer and current housing
 */

class Applicant extends Model
{
  const MAIN = 'main_applicant';
  const CO = 'co_applicant';

  protected $guarded = ['id'];

  protected $casts = [
    'same_address_as_main' => 'boolean',
    'birth_date' => 'date',
    'swiss_residence_since' => 'date',
    'debt_enforcement_last_2y' => 'boolean',
    'terminated_by_landlord' => 'boolean',
  ];

  public function application()
  {
    return $this->belongsTo(Application::class);
  }
}
