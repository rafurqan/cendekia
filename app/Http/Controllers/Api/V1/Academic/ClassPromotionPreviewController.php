<?php

namespace App\Http\Controllers\Api\V1\Academic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Academic\ClassPromotionRequest;
use App\Services\ClassPromotionService;
use App\Services\RecordAccessService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

class ClassPromotionPreviewController extends Controller
{
    public function __invoke(ClassPromotionRequest $request, ClassPromotionService $service, RecordAccessService $access): JsonResponse
    {
        $sourcePeriod = $request->sourcePeriod();
        $targetPeriod = $request->targetPeriod();

        abort_unless(
            $access->canManageAcademicPeriods($request->user(), $sourcePeriod, $targetPeriod),
            403,
        );

        return ApiResponse::data($service->preview($sourcePeriod->id, $targetPeriod->id));
    }
}
