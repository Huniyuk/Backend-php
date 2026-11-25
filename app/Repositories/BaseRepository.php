<?php

namespace App\Repositories;

use App\Repositories\Interfaces\BaseRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

abstract class BaseRepository implements BaseRepositoryInterface
{
    public function __construct(
        protected Model $model
    ) {}

    public function all(array $relations = []): Collection
    {
        return $this->model->newQuery()
            ->with($relations)
            ->get();
    }

    public function paginate(int $perPage = 10, array $relations = []): LengthAwarePaginator
    {
        $perPage = min(max($perPage, 1), 100);

        return $this->model->newQuery()
            ->with($relations)
            ->latest()
            ->paginate($perPage);
    }

    public function findById(string $id, array $relations = []): ?Model
    {
        return $this->model->newQuery()
            ->with($relations)
            ->find($id);
    }

    public function findOrFail(string $id, array $relations = []): Model
    {
        return $this->model->newQuery()
            ->with($relations)
            ->findOrFail($id);
    }

    public function findForUpdate(string $id, array $relations = []): ?Model
    {
        return $this->model->newQuery()
            ->with($relations)
            ->where($this->model->getKeyName(), $id)
            ->lockForUpdate()
            ->first();
    }

    public function create(array $data): Model
    {
        return $this->model->newQuery()->create($data);
    }

    public function update(string|Model $target, array $data): Model
    {
        $record = $target instanceof Model ? $target : $this->findOrFail($target);
        $record->update($data);

        return $record->fresh();
    }

    public function delete(string|Model $target): bool
    {
        $record = $target instanceof Model ? $target : $this->findOrFail($target);

        return (bool) $record->delete();
    }
}
