<?php
namespace App\Models;
class KeysModel extends MongoModel
{
 protected string $table='keys_code'; protected string $primaryKey='id_keys';
 protected array $allowedFields=['game','user_key','duration','expired_date','max_devices','devices','status','registrator'];
 public function getKeys($key=false,$where='user_key'){return $this->where($where,$key)->first();}
 public function getKeysGame($where){return $this->where($where)->first();}
 public function API_getKeys(){
  $u=(new UserModel())->getUser(); $rows=$u && (int)$u->level!==1?$this->where('registrator',$u->username)->findAll():$this->findAll();
  $req=service('request'); $total=count($rows); $search=$req->getGet('search'); $term=is_array($search)?trim((string)($search['value']??'')):'';
  if($term!=='') $rows=array_values(array_filter($rows,static function($r) use($term){foreach(['game','user_key','duration','expired_date','max_devices','devices','registrator'] as $f) if(stripos((string)($r->$f??''),$term)!==false)return true;return false;}));
  $filtered=count($rows); $order=$req->getGet('order'); $columns=['id_keys','game','user_key','devices','duration','expired_date','registrator'];
  if(is_array($order)&&isset($order[0])) { $idx=(int)($order[0]['column']??0); $field=$columns[$idx]??'id_keys'; $dir=strtolower((string)($order[0]['dir']??'desc'))==='asc'?1:-1; usort($rows,static fn($a,$b)=>(($a->$field??null)<=>($b->$field??null))*$dir); }
  $start=max(0,(int)$req->getGet('start')); $length=(int)$req->getGet('length'); if($length<1||$length>500)$length=10; $rows=array_slice($rows,$start,$length);
  $data=[]; foreach($rows as $r){$data[]=['id'=>$r->id_keys??'','game'=>$r->game??'','user_key'=>$r->user_key??'','duration'=>($r->duration??0).' Hours','expired'=>$r->expired_date??'','max_devices'=>$r->max_devices??0,'devices'=>!empty($r->devices)?count(array_filter(explode(',',(string)$r->devices))):0,'status'=>!empty($r->status)?'Active':'Inactive','registrator'=>$r->registrator??''];}
  return service('response')->setJSON(['draw'=>(int)$req->getGet('draw'),'recordsTotal'=>$total,'recordsFiltered'=>$filtered,'data'=>$data]);
 }
}
