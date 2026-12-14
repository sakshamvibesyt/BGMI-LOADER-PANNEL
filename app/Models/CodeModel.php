<?php
namespace App\Models;
class CodeModel extends MongoModel
{
 protected string $table='referral_code'; protected string $primaryKey='id_reff';
 protected array $allowedFields=['code','set_saldo','used_by','created_by'];
 public function getCode($limit=10,$order_by='DESC'){return $this->orderBy($this->primaryKey,$order_by)->findAll($limit);}
 public function useReferral($code,$username=false){$c=$this->checkCode($code);return $c&&$username?$this->update($c->id_reff,['used_by'=>$username]):false;}
 public function checkCode($code,$dehash=true){$code=$dehash?create_password($code,false):$code;return $this->where('code',$code)->first();}
}
