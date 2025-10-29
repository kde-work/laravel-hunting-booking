<?php

namespace App\Http\Controllers;

use App\Http\Requests\FilterGuidesRequest;
use App\Http\Resources\GuideResource;
use App\Models\Guide;

class GuideController extends Controller
{
    // Получить список активных гидов с фильтрацией по опыту
    public function index(FilterGuidesRequest $request)
    {
        $minExperience = $request->input('min_experience');
        
        $guides = Guide::active($minExperience)->get();

        return GuideResource::collection($guides);
    }
}
