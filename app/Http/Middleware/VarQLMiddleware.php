<?php

namespace App\Http\Middleware;

use App\VarQL\VarQL;
use Closure;
use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class VarQLMiddleware
{
    public function __construct(protected VarQL $varQL)
    {
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // For a true "middleware" experience, if 'varql' parameter is present,
        // we process it. This allows applying this middleware to any route
        // to enable VarQL capabilities on that route.
        if ($request->has('varql') || $request->header('X-VarQL')) {
            try {
                $results = $this->varQL->execute($request->all());
                return response()->json($results);
            } catch (InvalidArgumentException $e) {
                return response()->json(['error' => $e->getMessage()], 400);
            } catch (RuntimeException $e) {
                return response()->json(['error' => $e->getMessage()], 404);
            } catch (Exception $e) {
                return response()->json(['error' => 'VarQL Error: ' . $e->getMessage()], 500);
            }
        }

        return $next($request);
    }
}
