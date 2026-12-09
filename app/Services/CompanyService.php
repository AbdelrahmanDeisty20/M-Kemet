<?php

namespace App\Services;

use App\Http\Resources\CompanyResource;
use App\Models\Company;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyService
{
    use ApiResponse;

    /**
     * Get paginated list of approved companies with optional filters.
     */
    public function getCompanies(Request $request): JsonResponse
    {
        $query = Company::query()
            ->approved()
            ->with(['profession', 'country']);

        if ($request->filled('profession_id')) {
            $query->where('profession_id', $request->input('profession_id'));
        }

        if ($request->filled('country_id')) {
            $query->where('country_id', $request->input('country_id'));
        }

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('company_name', 'like', "%{$keyword}%")
                    ->orWhere('industry', 'like', "%{$keyword}%")
                    ->orWhere('age', 'like', "%{$keyword}%")
                    ->orWhereHas('profession', function ($p) use ($keyword) {
                        $p->where('title_ar', 'like', "%{$keyword}%")
                            ->orWhere('title_en', 'like', "%{$keyword}%");
                    });
            });
        }

        $perPage = min(max(1, (int) $request->input('per_page', 10)), 100);
        $companies = $query->latest()->paginate($perPage);

        return $this->paginated(
            CompanyResource::class,
            $companies,
            __('messages.companiesFetchedSuccessfully')
        );
    }

    /**
     * Get single approved company details by ID.
     */
    public function getCompany(string $id): JsonResponse
    {
        if (! ctype_digit($id)) {
            return $this->notFoundResponse(__('messages.notFound'));
        }

        $company = Company::query()
            ->approved()
            ->with(['profession', 'country'])
            ->find((int) $id);

        if (! $company) {
            return $this->notFoundResponse(__('messages.notFound'));
        }

        return $this->successResponse(
            new CompanyResource($company),
            __('messages.companiesFetchedSuccessfully')
        );
    }
}
