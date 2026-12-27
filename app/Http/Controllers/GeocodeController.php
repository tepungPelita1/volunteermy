<?php

namespace App\Http\Controllers;

use App\Services\Geocoder;
use Illuminate\Http\Request;
use Throwable;

class GeocodeController extends Controller
{
    // GET /geocode?q=Seksyen 7, Shah Alam: called by the map picker (resources/js/map-picker.js), answers with JSON
    public function __invoke(Request $request, Geocoder $geocoder)
    {
        $data = $request->validate(['q' => ['required', 'string', 'min:3', 'max:150']]);

        try {
            return response()->json($geocoder->search($data['q']));
        } catch (Throwable $e) {
            report($e);

            // API down or busy: the form still works with the town dropdown
            return response()->json(['message' => 'Address search is not available right now. Try again, or choose a town.'], 503);
        }
    }
}
