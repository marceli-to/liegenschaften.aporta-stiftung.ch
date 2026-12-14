<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Http\Resources\DataCollection;
use App\Models\Collection;
use App\Models\CollectionItem;
use App\Http\Requests\CollectionStoreRequest;
use App\Models\Apartment;
use App\Models\Application;
use App\Models\MailQueue;
use App\Support\CurrentEstate;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
  /**
   * Get a list of collections of the current estate
   * 
   * @param CurrentEstate $estate
   * @return \Illuminate\Http\Response
   */
  public function get(CurrentEstate $estate)
  { 
    return new DataCollection(Collection::with('estate', 'items.apartment.room', 'items.apartment.floor', 'items.apartment.building')->where('estate_id', $estate->id())->get());
  }

  /**
   * Get a single collection
   * 
   * @param Collection $collection
   * @return \Illuminate\Http\Response
   */
  public function find(Collection $collection)
  {
    $collection = Collection::with('estate', 'application:id,uuid', 'items.apartment.room', 'items.apartment.floor', 'items.apartment.building')->find($collection->id);
    return response()->json($collection);
  }

  /**
   * Store a newly created collection
   *
   * @param  \Illuminate\Http\CollectionStoreRequest $request
   * @return \Illuminate\Http\Response
   */
  public function store(CollectionStoreRequest $request)
  {
    foreach($request->input('candidates') as $candidate)
    {
      $collection = $this->create($request->estateId(), $candidate, $request->input('items'), $request->input('remarks'));
    }
 
    return response()->json(['collectionId' => $collection->id]);
  }

  /**
   * Update a collection
   *
   * @param Collection $collection
   * @param  \Illuminate\Http\CollectionStoreRequest $request
   * @return \Illuminate\Http\Response
   */
  public function update(Collection $collection, CollectionStoreRequest $request)
  {
    $collection->items()->delete();
    $collection->delete();

    foreach($request->input('candidates') as $candidate)
    {
      $collection = $this->create($request->estateId(), $candidate, $request->input('items'), $request->input('remarks'));
    }

    return response()->json(['collectionId' => $collection->id]);
  }

  protected function create($estateId, $candidate, $items, $remarks = null)
  {
    $collection = Collection::create([
      'uuid' => \Str::uuid(),
      'salutation' => $candidate['salutation'],
      'name' => $candidate['name'],
      'firstname' => $candidate['firstname'],
      'email' => $candidate['email'],
      'remarks' => $remarks,
      'valid_until' => \Carbon\Carbon::now()->addDays(5),
      'estate_id' => $estateId,
      'application_id' => empty($candidate['application']) ? null : Application::where('uuid', $candidate['application'])->value('id'),
    ]);
    $collection->save();

    foreach($items as $item)
    {
      $apartment = Apartment::where('uuid', $item)->first();
      $collectionItem = CollectionItem::create([
        'uuid' => \Str::uuid(),
        'collection_id' => $collection->id,
        'apartment_id'  => $apartment->id
      ]);
      $collectionItem->save();
    }

    // Add collection data to mail_queue
    MailQueue::create([
      'type' => 'offer',
      'data' => Collection::with('estate', 'items.apartment.room', 'items.apartment.floor', 'items.apartment.building')->find($collection->id)->toJson()
    ]);

    return $collection;
  }

}
