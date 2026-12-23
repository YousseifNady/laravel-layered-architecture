<?php

namespace App\Src\Presentation\Http\Controllers\Fine;

use App\Src\Business\Actions\Fine\PaginateFines;
use App\Src\Business\Actions\Fine\PayFine;
use App\Src\Presentation\Http\Controllers\Controller;
use App\Src\Presentation\Http\Requests\Fine\IndexFinesRequest;
use App\Src\Presentation\Http\Resources\Fine\FineResource;
use App\Src\Presentation\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class FineController extends Controller
{
    public function index(IndexFinesRequest $request, PaginateFines $action): JsonResponse
    {
        Gate::authorize('fines.viewAny');

        $filters = $request->validated();
        $userId = Gate::allows('fines.viewAll') ? null : Auth::id();

        $fines = $action->handle(
            userId: $userId,
            paid: Arr::get($filters, 'paid'),
            perPage: Arr::get($filters, 'per_page'),
            page: Arr::get($filters, 'page')
        );

        return ApiResponse::paginated(
            data: FineResource::collection($fines),
            message: 'Fines retrieved successfully'
        );
    }

    public function pay(PayFine $action, int $fineId): JsonResponse
    {
        Gate::authorize('fines.pay');

        $action->handle(fineId: $fineId);

        return ApiResponse::success(message: 'Fine paid successfully');
    }
}
