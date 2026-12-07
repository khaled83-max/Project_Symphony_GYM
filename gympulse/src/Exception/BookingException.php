<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

/**
 * Custom domain exception for booking related errors.
 */
class BookingException extends BadRequestHttpException
{
    public static function alreadyBooked(): self
    {
        return new self('You have already booked this schedule.');
    }

    public static function classFull(): self
    {
        return new self('The class is fully booked.');
    }

    public static function inactiveAccount(): self
    {
        return new self('Your account is inactive.');
    }

    public static function invalidState(): self
    {
        return new self('Invalid booking state.');
    }
}
