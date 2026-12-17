<?php

namespace App\Http\Controllers;

use App\Support\ApiDocsSpec;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ApiDocsController extends Controller
{
    public function index(): View
    {
        $groups = ApiDocsSpec::groups();
        $totalEndpoints = array_sum(array_map(fn ($g) => count($g['endpoints']), $groups));

        return view('docs', [
            'baseUrl' => ApiDocsSpec::baseUrl(),
            'openapiUrl' => url('/docs/openapi.json'),
            'markdownUrl' => url('/docs.md'),
            'groups' => $groups,
            'totalEndpoints' => $totalEndpoints,
            'tsTypes' => ApiDocsSpec::typeScriptTypes(),
            'fullMarkdown' => ApiDocsSpec::toMarkdown(),
            'aiPrompt' => ApiDocsSpec::aiAgentPrompt(),
        ]);
    }

    public function openapi(): JsonResponse
    {
        return response()->json(
            ApiDocsSpec::toOpenApi(),
            200,
            [],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        );
    }

    public function markdown(): Response
    {
        return response(ApiDocsSpec::toMarkdown(), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="PV-HDSD-ERP-API-DOCS.md"',
        ]);
    }
}
