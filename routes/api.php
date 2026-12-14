<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\ApartmentController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\CollectionController;
use App\Http\Controllers\Api\CollectionItemController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\TenantController;
use App\Http\Controllers\Api\EstateController;
use App\Http\Controllers\Api\ApplicationController;
use App\Http\Controllers\Api\V1\ApplicationController as IntakeApplicationController;
use App\Http\Controllers\Api\V1\LookupController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Sign-ups from the estate websites (kornhaus-roetelstrasse.ch), admin domain only:
// the form's choices (browser, CORS) and the sign-up itself (server to server)
Route::domain(config('client.admin_domain'))->prefix('v1')->group(function() {
  Route::get('lookups', [LookupController::class, 'show'])->middleware('throttle:60,1');
  Route::post('applications', [IntakeApplicationController::class, 'store'])
    ->middleware(['auth.intake', 'throttle:120,1', 'max.body']);
});

Route::get('/user-collection/{collection:uuid}/item/{collectionItem:uuid}', [UserCollectionController::class, 'show']);
Route::get('/user-collection/{collection:uuid}', [UserCollectionController::class, 'list']);
Route::post('/user-collection', [UserCollectionController::class, 'reply']);

Route::middleware('auth:sanctum')->group(function() {
  // Users: editors only see and change their own profile
  Route::get('user', [UserController::class, 'find']);
  Route::put('user/{user}', [UserController::class, 'update']);
  Route::middleware('role:admin')->group(function() {
    Route::get('users', [UserController::class, 'get']);
    Route::post('user', [UserController::class, 'create']);
    Route::delete('user/{user}', [UserController::class, 'destroy']);
  });

  // The estate the admin works on
  Route::put('estate', [EstateController::class, 'update']);

  // Apartments
  Route::post('apartments/filter', [ApartmentController::class, 'filter']);
  Route::get('apartments', [ApartmentController::class, 'get']);
  Route::post('apartments', [ApartmentController::class, 'fetch']);
  Route::put('apartment/{apartment:uuid}', [ApartmentController::class, 'update']);
  Route::get('apartment/{apartment:uuid}', [ApartmentController::class, 'find']);
  Route::put('apartment/assign/{apartment:uuid}', [ApartmentController::class, 'assign']);
  Route::put('apartment/finalize/{apartment:uuid}', [ApartmentController::class, 'finalize']);
  Route::delete('apartment/{apartment:uuid}', [ApartmentController::class, 'reset']);

  // Settings
  Route::get('settings/buildings', [SettingsController::class, 'buildings']);
  Route::get('settings/rooms', [SettingsController::class, 'rooms']);
  Route::get('settings/floors', [SettingsController::class, 'floors']);
  Route::get('settings/exteriors', [SettingsController::class, 'exteriors']);
  Route::get('settings/rent', [SettingsController::class, 'rent']);
  Route::get('settings/states', [SettingsController::class, 'states']);

  // Collection items
  Route::get('collection-items', [CollectionItemController::class, 'get']);
  Route::get('collection-items/{item}', [CollectionItemController::class, 'find']);
  Route::delete('collection-item/{collectionItem:uuid}', [CollectionItemController::class, 'destroy']);

  // Collections
  Route::get('collections', [CollectionController::class, 'get']);
  Route::get('collection/{collection:uuid}', [CollectionController::class, 'find']);
  Route::post('collection', [CollectionController::class, 'store']);
  Route::put('collection/{collection:uuid}', [CollectionController::class, 'update']);

  // Tenants
  Route::get('tenants/{searchTerm?}', [TenantController::class, 'get']);

  // Sign-ups (Anmeldungen) from the estate's website, read-only
  Route::post('applications/matching', [ApplicationController::class, 'matching']);
  Route::get('applications/{searchTerm?}', [ApplicationController::class, 'get']);
  Route::get('application/{application:uuid}', [ApplicationController::class, 'find']);


});