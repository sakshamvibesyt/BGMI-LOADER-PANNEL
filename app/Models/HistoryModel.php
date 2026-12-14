<?php
namespace App\Models;
class HistoryModel extends MongoModel
{
 protected string $table='history'; protected string $primaryKey='id_history';
 protected array $allowedFields=['keys_id','user_do','info'];
 public function getAll($limit=10,$orderBy='DESC'){return $this->orderBy('id_history',$orderBy)->findAll($limit);}
}
