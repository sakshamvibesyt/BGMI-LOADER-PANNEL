<?php
namespace App\Models;
class Status extends MongoModel
{
 protected string $table='onoff'; protected string $primaryKey='id'; protected array $allowedFields=['status','myinput'];
}
