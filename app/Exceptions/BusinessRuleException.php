<?php

namespace App\Exceptions;

use DomainException;

/**
 * A request that is valid but not possible right now.
 * The message is written for the person using the app and is safe to show.
 */
abstract class BusinessRuleException extends DomainException {}
