<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Imports the provided sample data, mapping its camelCase keys
     * (clientName, startDate, ...) to this app's snake_case columns.
     */
    public function run(): void
    {
        $path = database_path('seeders/data/projects.json');
        $projects = json_decode(file_get_contents($path), associative: true);

        foreach ($projects as $project) {
            Project::updateOrCreate(
                ['id' => $project['id']],
                [
                    'client_name' => $project['clientName'],
                    'project_name' => $project['projectName'],
                    'description' => $project['description'],
                    'status' => $project['status'],
                    'priority' => $project['priority'],
                    'start_date' => $project['startDate'],
                    'due_date' => $project['dueDate'],
                ]
            );
        }
    }
}
