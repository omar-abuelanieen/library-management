<?php
namespace App\Exceptions;

use Exception;

class ConfirmationRequiredException extends Exception
{
    public function __construct()
    {
        parent::__construct('Confirmation is required for this action.');
    }
}