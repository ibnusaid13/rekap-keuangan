<?php

namespace App\Http\Controllers;

use App\Services\PredictionService;
use Illuminate\View\View;

class PredictionController extends Controller
{
    public function index(PredictionService $predictionService): View
    {
        $analysis = $predictionService->analyze();

        return view('pages.prediction', $analysis);
    }
}
