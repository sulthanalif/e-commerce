<?php

namespace App\Services;

use App\Interfaces\BlogTagRepositoryInterface;
use App\Models\BlogTag;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class BlogTagService
{
    public function __construct(
        private BlogTagRepositoryInterface $repository
    ) {}

    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return $this->repository->paginate($perPage);
    }

    public function all(): Collection
    {
        return $this->repository->all();
    }

    public function findById(string $id): ?BlogTag
    {
        return $this->repository->findById($id);
    }

    public function store(array $data): BlogTag
    {
        return $this->repository->store($data);
    }

    public function update(BlogTag $tag, array $data): BlogTag
    {
        return $this->repository->update($tag, $data);
    }

    public function delete(BlogTag $tag): void
    {
        $this->repository->delete($tag);
    }
}
