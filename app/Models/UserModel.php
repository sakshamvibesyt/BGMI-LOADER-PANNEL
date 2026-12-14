<?php
namespace App\Models;
use CodeIgniter\I18n\Time;
class UserModel extends MongoModel
{
 protected string $table='users'; protected string $primaryKey='id_users';
 protected array $allowedFields=['username','fullname','saldo','level','status','uplink','password','user_ip'];
 public function getUser($userid=false,$where='default') { $userid=$userid?:session()->userid; $field=$where==='default'?'id_users':$where; return $this->where($field,$userid)->first(); }
 public function getUserList($select='*') { return $this->select($select)->findAll(); }
 public function API_getUser() {
  $user=$this->getUser();
  $rows=$user && (int)$user->level!==1 ? $this->where('uplink',$user->username)->findAll() : $this->findAll();
  $req=service('request'); $total=count($rows); $search=$req->getGet('search'); $term=is_array($search)?trim((string)($search['value']??'')):'';
  if($term!=='') $rows=array_values(array_filter($rows,static function($r) use($term){ foreach(['username','fullname','saldo','uplink'] as $f) if(stripos((string)($r->$f??''),$term)!==false) return true; return false; }));
  $filtered=count($rows); $order=$req->getGet('order'); $columns=['id_users','username','fullname','level','saldo','status','uplink'];
  if(is_array($order)&&isset($order[0])) { $idx=(int)($order[0]['column']??0); $field=$columns[$idx]??'id_users'; $dir=strtolower((string)($order[0]['dir']??'desc'))==='asc'?1:-1; usort($rows,static fn($a,$b)=>(($a->$field??null)<=>($b->$field??null))*$dir); }
  $start=max(0,(int)$req->getGet('start')); $length=(int)$req->getGet('length'); if($length<1||$length>500) $length=10; $rows=array_slice($rows,$start,$length);
  $data=[]; foreach($rows as $r){$data[]=['id'=>$r->id_users??'','username'=>$r->username??'','fullname'=>word_limiter($r->fullname??'',1,''),'saldo'=>$r->saldo??0,'level'=>getLevel($r->level??0),'status'=>$r->status??0,'uplink'=>$r->uplink??''];}
  return service('response')->setJSON(['draw'=>(int)$req->getGet('draw'),'recordsTotal'=>$total,'recordsFiltered'=>$filtered,'data'=>$data]);
 }
 public function checkAuthFilter() { $session=session(); $expires=$session->time_login; if(Time::now()->isBefore($expires)){ $u=$this->getUser($session->userid); if($u && $u->level<=2 && $u->status==1) return $u; $msg='Level or account status invalid!'; } else $msg='Session account expired!'; return $this->AuthSessionLogout($msg); }
 public function AuthSessionLogout($msg='Session terminate') { session()->remove(['userid','unames','time_login','time_since']); return redirect()->to('login')->with('msgDanger',$msg); }
}
