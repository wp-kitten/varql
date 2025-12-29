<?php

namespace App\Http\Controllers;

use App\VarQL\VarQL;
use Exception;
use Illuminate\Http\Request;
use InvalidArgumentException;
use RuntimeException;

class VarQLController extends Controller
{
    public function __construct(protected VarQL $varQL)
    {
        //
    }

    public function handle(Request $request)
    {
        try {
            $results = $this->varQL->execute(
                $request->all()
            );

            return response()->json($results);
        }
        catch (\Psr\SimpleCache\InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
        catch (InvalidArgumentException $e) {
            return response()->json(['error' => $e->getMessage()], 400);
        }
        catch (RuntimeException $e) {
            return response()->json(['error' => $e->getMessage()], 404);
        }
        catch (Exception $e) {
            return response()->json(['error' => 'An unexpected error occurred'], 500);
        }
    }
}
