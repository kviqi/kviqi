<?php

namespace App\Enums;

enum TodoSort: string
{
    case Deadline = 'deadline';
    case CreatedAtAsc = 'created_at_asc';
    case CreatedAtDesc = 'created_at_desc';
}
