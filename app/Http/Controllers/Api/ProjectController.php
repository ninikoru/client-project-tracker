<?php

namespace App\Http\Controllers\Api;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProjectRequest;
use App\Http\Requests\UpdateProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    /**
     * GET /projects
     *
     * Supports the optional bonus features via query string, all of which
     * are no-ops when omitted:
     *   - search   (matches client name or project name, case-insensitive)
     *   - status   (exact match against a valid ProjectStatus)
     *   - priority (exact match against a valid ProjectPriority)
     *   - sort_by  (due_date|start_date|priority|status|client_name|project_name|created_at)
     *   - sort_dir (asc|desc, defaults to desc)
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'nullable', Rule::enum(ProjectStatus::class)],
            'priority' => ['sometimes', 'nullable', Rule::enum(ProjectPriority::class)],
            'sort_by' => ['sometimes', 'nullable', 'in:due_date,start_date,priority,status,client_name,project_name,created_at'],
            'sort_dir' => ['sometimes', 'nullable', 'in:asc,desc'],
        ]);

        $projects = Project::query()
            ->search($validated['search'] ?? null)
            ->status($validated['status'] ?? null)
            ->priority($validated['priority'] ?? null)
            ->sorted($validated['sort_by'] ?? null, $validated['sort_dir'] ?? null)
            ->get();

        return ProjectResource::collection($projects);
    }

    /**
     * POST /projects
     */
    public function store(StoreProjectRequest $request): JsonResponse
    {
        $project = Project::create($request->validated());

        return (new ProjectResource($project))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * GET /projects/{project}
     */
    public function show(Project $project): ProjectResource
    {
        return new ProjectResource($project);
    }

    /**
     * PUT /projects/{project}
     */
    public function update(UpdateProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return new ProjectResource($project);
    }

    /**
     * DELETE /projects/{project}
     */
    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(null, 204);
    }
}
