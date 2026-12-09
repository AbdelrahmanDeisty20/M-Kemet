<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\CompanyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    public function __construct(
        protected CompanyService $companyService
    ) {
    }

    /**
     * Display a listing of companies.
     */
    public function index(Request $request): JsonResponse
    {
        return $this->companyService->getCompanies($request);
    }

    /**
     * Display the specified company.
     */
    public function show(string $id): JsonResponse
    {
        return $this->companyService->getCompany($id);
    }
}
