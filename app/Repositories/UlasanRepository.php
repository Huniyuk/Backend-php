<?php

namespace App\Repositories;

use App\Models\Ulasan;
use App\Repositories\Interfaces\UlasanRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

class UlasanRepository extends BaseRepository implements UlasanRepositoryInterface
{
    public function __construct(Ulasan $model)
    {
        parent::__construct($model);
    }

    public function paginateAll(int $perPage = 10): LengthAwarePaginator
    {
        return $this->paginate($perPage, ['kosts', 'users']);
    }

    public function findById(string $id, array $relations = ['kosts', 'users']): ?Model
    {
        return parent::findById($id, $relations);
    }

    public function findOrFail(string $id, array $relations = ['kosts', 'users']): Model
    {
        return parent::findOrFail($id, $relations);
    }
}
