<?php

namespace App\Models;

/** Same paper format and optimistic revision guard as a final, with an independent history. */
class DiagnosticAttempt extends FinalSitting
{
    protected $table = 'diagnostic_attempts';
}
