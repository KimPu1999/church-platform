<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FellowshipYear extends Model { protected $fillable = ['name','starts_on','ends_on','status','created_by','closed_at','closed_by']; protected $casts = ['starts_on'=>'date','ends_on'=>'date','closed_at'=>'datetime']; public function annualRecords() { return $this->hasMany(FellowshipAnnualRecord::class); } }
