<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApplicationListResource;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Support\CurrentEstate;

/**
 * The sign-ups (Anmeldungen) of the current estate, read-only
 */

class ApplicationController extends Controller
{
  /**
   * The current estate's sign-ups, newest first; the search term matches
   * the name, e-mail or phone of either person
   *
   * @param CurrentEstate $estate
   * @param string|null $searchTerm
   */
  public function get(CurrentEstate $estate, $searchTerm = null)
  {
    $query = Application::with('mainApplicant', 'coApplicant', 'rooms')
      ->where('estate_id', $estate->id())
      ->orderByDesc('submitted_at')
      ->orderByDesc('id');

    if ($searchTerm)
    {
      $phone = preg_replace('/\D/', '', $searchTerm);
      $query->whereHas('applicants', function ($query) use ($searchTerm, $phone) {
        $query->where(function ($query) use ($searchTerm, $phone) {
          $query->where('first_name', 'LIKE', "%{$searchTerm}%")
            ->orWhere('last_name', 'LIKE', "%{$searchTerm}%")
            ->orWhere('email', 'LIKE', "%{$searchTerm}%");
          // Phones are stored as E.164 (+41791234567): «079 123» finds them too
          if (strlen($phone) >= 3)
          {
            $query->orWhere('mobile_phone', 'LIKE', '%' . ltrim($phone, '0') . '%')
              ->orWhere('landline_phone', 'LIKE', '%' . ltrim($phone, '0') . '%');
          }
        });
      });
    }

    return ApplicationListResource::collection($query->get());
  }

  /**
   * A sign-up with all its data, only of the current estate
   *
   * @param CurrentEstate $estate
   * @param Application $application
   */
  public function find(CurrentEstate $estate, Application $application)
  {
    abort_if($application->estate_id !== $estate->id(), 404);
    $application->load('applicants', 'children', 'rooms', 'floors', 'estate');

    return new ApplicationResource($application);
  }
}
