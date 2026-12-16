<?php
namespace App\Enums;

enum FineType: string
{
    case Late = 'late';
    case Lost = 'lost';
    case Damaged = 'damaged';
}
