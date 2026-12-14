<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class ApplicationChild extends Model
{
  protected $table = 'application_children';

  protected $guarded = ['id'];

  public function application()
  {
    return $this->belongsTo(Application::class);
  }
}
