<?php
namespace App\Models;

use App\Libraries\MongoStore;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Operation\FindOneAndUpdate;

abstract class MongoModel
{
    protected string $table = '';
    protected string $primaryKey = 'id';
    protected array $allowedFields = [];
    protected array $filters = [];
    protected array $sort = [];
    protected ?int $rowLimit = null;
    protected array $projection = [];
    protected array $pendingSet = [];

    protected function collection() { return MongoStore::collection($this->table); }
    protected function resetQuery(): void { $this->filters=[]; $this->sort=[]; $this->rowLimit=null; $this->projection=[]; }

    public function where($field, $value = null)
    {
        if (is_array($field)) { foreach ($field as $k=>$v) $this->where($k,$v); return $this; }
        $operator = '=';
        if (preg_match('/^([a-zA-Z0-9_]+)\s*(<=|>=|!=|<>|<|>|=)$/', trim((string)$field), $m)) { $field=$m[1]; $operator=$m[2]; }
        $mongoOp = ['='=>null,'!='=>'$ne','<>'=>'$ne','<'=>'$lt','<='=>'$lte','>'=>'$gt','>='=>'$gte'][$operator];
        if ($mongoOp === null) $this->filters[$field] = $value;
        else $this->filters[$field][$mongoOp] = $value;
        return $this;
    }

    public function limit(int $limit) { $this->rowLimit=max(0,$limit); return $this; }
    public function orderBy(string $field, string $direction='ASC') { $this->sort[$field]=strtoupper($direction)==='DESC'?-1:1; return $this; }
    public function select($fields='*') { if ($fields !== '*') { foreach ((array)$fields as $f) $this->projection[$f]=1; } return $this; }
    public function set(string $field, $value=null) { if (is_array($field)) $this->pendingSet=array_merge($this->pendingSet,$field); else $this->pendingSet[$field]=$value; return $this; }

    public function get()
    {
        $options=[]; if ($this->sort) $options['sort']=$this->sort; if ($this->rowLimit!==null) $options['limit']=$this->rowLimit; if ($this->projection) $options['projection']=$this->projection;
        $rows=iterator_to_array($this->collection()->find($this->filters,$options),false);
        $this->resetQuery();
        return new MongoResult($rows);
    }
    public function getWhere(array $filter) { $this->where($filter); return $this->get(); }
    public function findAll(?int $limit=null): array { if ($limit!==null) $this->limit($limit); return $this->get()->getResultObject(); }
    public function first() { $this->limit(1); return $this->get()->getFirstRow(); }
    public function countAllResults(): int { $n=$this->collection()->countDocuments($this->filters); $this->resetQuery(); return $n; }

    public function insert(array $data, bool $returnID=false)
    {
        $data=$this->filterFields($data);
        $id=$this->nextId();
        $data[$this->primaryKey]=$id;
        $now=date('Y-m-d H:i:s');
        if (!array_key_exists('created_at',$data)) $data['created_at']=$now;
        $data['updated_at']=$now;
        $this->collection()->insertOne($data);
        return $returnID ? $id : true;
    }
    public function update($id=null, ?array $data=null)
    {
        if (is_array($id) && $data===null) { $data=$id; $id=null; }
        $data=$this->filterFields($data ?? $this->pendingSet);
        $this->pendingSet=[];
        if (isset($data['updated_at'])===false) $data['updated_at']=date('Y-m-d H:i:s');
        $filter=$this->filters;
        if ($id!==null) $filter[$this->primaryKey]=is_numeric($id)?(int)$id:$id;
        if (!$filter) return false;
        $result=$this->collection()->updateMany($filter,['$set'=>$data]);
        $this->resetQuery();
        return $result->getMatchedCount()>0;
    }
    public function delete()
    {
        $filter=$this->filters; if (!$filter) return false;
        $result=$this->collection()->deleteMany($filter); $this->resetQuery();
        return $result->getDeletedCount()>0;
    }
    public function find($id) { return $this->collection()->findOne([$this->primaryKey=>is_numeric($id)?(int)$id:$id]); }
    public function getById($id) { return $this->find($id); }
    protected function filterFields(array $data): array
    {
        if (!$this->allowedFields) return $data;
        return array_intersect_key($data,array_flip($this->allowedFields));
    }
    private function nextId(): int
    {
        $counter=MongoStore::collection('_counters')->findOneAndUpdate(
            ['_id'=>$this->table], ['$inc'=>['seq'=>1]],
            ['upsert'=>true,'returnDocument'=>FindOneAndUpdate::RETURN_DOCUMENT_AFTER]
        );
        return (int)$counter['seq'];
    }
}

final class MongoResult
{
    private array $rows;
    public function __construct(array $rows) { $this->rows=array_map(static function($row){ return is_array($row)?(object)$row:$row; },$rows); }
    public function getResultObject(): array { return $this->rows; }
    public function getRowObject() { return $this->rows[0] ?? null; }
    public function getFirstRow() { return $this->rows[0] ?? null; }
}
