<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The estate websites' bearer key, compared by its SHA-256 hash
 * (client.intake_api_key_hash)
 */

class EnsureIntakeApiKey
{
  public function handle(Request $request, Closure $next): Response
  {
    if (!preg_match('/^Bearer\s+(\S+)$/i', (string) $request->header('Authorization', ''), $matches))
    {
      abort(401, 'Missing or malformed Authorization header.');
    }

    $expected = (string) config('client.intake_api_key_hash');
    if ($expected === '')
    {
      abort(500, 'Intake API key is not configured.');
    }

    if (!hash_equals($expected, hash('sha256', $matches[1])))
    {
      abort(403, 'Invalid intake API key.');
    }

    return $next($request);
  }
}
