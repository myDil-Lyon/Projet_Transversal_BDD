<?php
declare(strict_types=1);

namespace App\Models;

enum TypeModification: string
{
    case Stock = 'stock';
    case Prix  = 'prix';
}
