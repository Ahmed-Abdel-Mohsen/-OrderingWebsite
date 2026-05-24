<?php

namespace App\Exceptions;

use Exception;

class CannotDeleteCategoryException extends Exception
{
    public function __construct()
    {
        parent::__construct(
            'Category cannot be deleted because it still has products. Remove or reassign all products first.'
        );
    }
}
