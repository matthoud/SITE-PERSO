<?php

namespace App\Services\Github;

use RuntimeException;

/**
 * Échec de synchronisation GitHub ; le message, en français, ne contient
 * jamais le jeton.
 */
class GithubSyncException extends RuntimeException {}
