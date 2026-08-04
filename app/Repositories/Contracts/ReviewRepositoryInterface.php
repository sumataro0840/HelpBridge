<?php

namespace App\Repositories\Contracts;

use App\Models\Review;

interface ReviewRepositoryInterface
{
    public function create(array $data): Review;

    public function update(Review $review, array $data): Review;

    public function delete(Review $review): void;
}
