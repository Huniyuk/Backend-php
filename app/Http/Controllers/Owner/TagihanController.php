<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Tagihan\StoreTagihanRequest;
use App\Http\Resources\TagihanSewaResource;
use App\Services\Contracts\TagihanSewaServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TagihanController extends Controller
{
    public function __construct(
        protected TagihanSewaServiceInterface $tagihanService
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->only(['status', 'search']);
        $perPage = (int) $request->query('per_page', 10);

        $paginator = $this->tagihanService->getTagihanOwner($request->user(), $filters, $perPage);

        return response()->json([
            'message' => 'Daftar tagihan sewa unit kos berhasil dimuat.',
            'data'    => TagihanSewaResource::collection($paginator),
            'meta'    => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
            ],
        ], 200);
    }

    public function store(StoreTagihanRequest $request): JsonResponse
    {
        $tagihan = $this->tagihanService->buatTagihan(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'message' => 'Tagihan sewa kamar baru berhasil diterbitkan.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tagihan = $this->tagihanService->getDetailTagihan($id, $request->user());

        return response()->json([
            'message' => 'Detail data tagihan sewa.',
            'data'    => new TagihanSewaResource($tagihan),
        ], 200);
    }
}
