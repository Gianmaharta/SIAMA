<?php

namespace App\Models;

use CodeIgniter\Model;
use CodeIgniter\Publisher\Publisher;

class BaseModel extends Model
{
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // To be overridden if needed
    protected $beforeInsert = ['generateUuid', 'setCreatedBy'];
    protected $beforeUpdate = ['setUpdatedBy'];

    protected function generateUuid(array $data)
    {
        if ($this->useAutoIncrement) {
            return $data;
        }

        if (empty($data['data'][$this->primaryKey])) {
            $data['data'][$this->primaryKey] = generate_uuidv7();
        }
        return $data;
    }

    protected function setCreatedBy(array $data)
    {
        if (function_exists('session') && session()->has('user_id')) {
            $data['data']['created_by'] = session()->get('user_id');
        }
        return $data;
    }

    protected function setUpdatedBy(array $data)
    {
        if (function_exists('session') && session()->has('user_id')) {
            $data['data']['updated_by'] = session()->get('user_id');
        }
        return $data;
    }
}
