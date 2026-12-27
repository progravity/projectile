<?php

namespace App\Mcp;

use RuntimeException;

/**
 * A tool turning a call down. The message says what was wrong and what to do
 * instead, and is shown to the AI as it is.
 */
class Refusal extends RuntimeException {}
