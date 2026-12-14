<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AppraisalPdfController extends Controller
{
    public function show(Request $request, string $stage, string $hash)
    {
        $jsonRequest = clone $request;
        $jsonRequest->headers->set('Accept', 'application/json');
        $response = match ($stage) {
            'planning' => app(PerformanceAppraisalController::class)->showPlanning($jsonRequest, $hash),
            'monitoring' => app(MonitoringDetailController::class)->show($jsonRequest, $hash),
            'year-end' => app(YearEndReviewController::class)->show($jsonRequest, $hash),
            default => abort(404),
        };
        $data = $response->getData(true);
        $document = $data['planning'] ?? $data['document'];
        $number = $document['template_id'] ?? $document['docid'];
        return Pdf::loadView('pages.performance-management.appraisal-detail-pdf', compact('data', 'document', 'stage', 'number'))
            ->setPaper('a4', 'landscape')->stream(preg_replace('/[^A-Za-z0-9_-]/', '_', $number).'.pdf');
    }
}
