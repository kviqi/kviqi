<?php

namespace App\Actions\Todo;

use App\Actions\Todo\Data\TodoData;
use App\Models\Todo;

class GetTodo
{
    public function handle(Todo $todo): TodoData
    {
        return TodoData::fromModel($todo);
    }
}
