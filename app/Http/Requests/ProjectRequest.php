<?php

namespace App\Http\Requests;

use App\Enums\ProjectPriority;
use App\Enums\ProjectStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Base rules shared by StoreProjectRequest and UpdateProjectRequest.
 *
 * The API treats PUT /projects/:id as a full replacement (per the
 * requirements), so create and update currently validate the same shape.
 * They're still kept as two classes - rather than one reused for both
 * routes - so the two intents can diverge later (e.g. an update that
 * allows partial fields) without reshaping this one.
 */
abstract class ProjectRequest extends FormRequest
{
    /**
     * Everyone can use this API for now; see README for why authentication
     * was left out of this assessment.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'client_name' => ['required', 'string', 'max:255'],
            'project_name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::enum(ProjectStatus::class)],
            'priority' => ['required', Rule::enum(ProjectPriority::class)],
            'start_date' => ['required', 'date'],
            // "Due date cannot be earlier than start date" - allowing the
            // same day covers the common one-day project case; nothing in
            // the requirements suggests due_date must strictly exceed it.
            'due_date' => ['required', 'date', 'after_or_equal:start_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'due_date.after_or_equal' => 'Due date cannot be earlier than the start date.',
            'status.enum' => 'Status must be one of: '.implode(', ', ProjectStatus::values()).'.',
            'priority.enum' => 'Priority must be one of: '.implode(', ', ProjectPriority::values()).'.',
        ];
    }
}
