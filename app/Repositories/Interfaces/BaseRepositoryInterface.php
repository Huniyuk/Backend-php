<?php

namespace App\Repositories\Interfaces;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

interface BaseRepositoryInterface
{
    public function all(array $relations = []): Collection;

    public function paginate(int $perPage = 10, array $relations = []): LengthAwarePaginator;

    public function findById(string $id, array $relations = []): ?Model;

    public function findOrFail(string $id, array $relations = []): Model;

    public function findForUpdate(string $id, array $relations = []): ?Model;

    public function create(array $data): Model;

    public function update(string|Model $target, array $data): Model;

    public function delete(string|Model $target): bool;
}
