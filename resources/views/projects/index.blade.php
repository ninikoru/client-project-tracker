<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name') }}</title>
    <meta name="description" content="Track client projects, status, and priority for the agency in one place.">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-canvas text-ink antialiased" x-data="projectTracker()" x-cloak>

    <div class="min-h-full pb-16">
        {{-- Masthead --}}
        <header class="border-b border-line bg-surface">
            <div class="mx-auto max-w-6xl px-6 py-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="file-tag text-xs uppercase tracking-widest">Worklane</p> {{-- Meaning: a centralized workspace that keeps client projects, tasks, deadlines, and progress organized in one clear “lane” --}}
                    <h1 class="font-display text-2xl font-semibold tracking-tight">Client Project Tracker</h1>
                </div>
                <button type="button" class="btn btn-primary" @click="openCreateDrawer()">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4">
                        <path d="M10 4a.75.75 0 0 1 .75.75v4.5h4.5a.75.75 0 0 1 0 1.5h-4.5v4.5a.75.75 0 0 1-1.5 0v-4.5h-4.5a.75.75 0 0 1 0-1.5h4.5v-4.5A.75.75 0 0 1 10 4Z" />
                    </svg>
                    New project
                </button>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-6 py-8 space-y-5">
            {{-- Control bar --}}
            <div class="flex flex-wrap items-end gap-3 bg-surface border border-line rounded-xl p-4">
                <div class="flex-1 min-w-[220px]">
                    <label class="field-label" for="search">Search</label>
                    <input
                        id="search"
                        type="text"
                        placeholder="Client or project name…"
                        class="field-input"
                        x-model="filters.search"
                        @input="onSearchInput()"
                    >
                </div>
                <div class="w-40">
                    <label class="field-label" for="status-filter">Status</label>
                    <select id="status-filter" class="field-input" x-model="filters.status" @change="onFilterChange()">
                        <option value="">All statuses</option>
                        <template x-for="s in statusOptions" :key="s">
                            <option :value="s" x-text="s"></option>
                        </template>
                    </select>
                </div>
                <div class="w-36">
                    <label class="field-label" for="priority-filter">Priority</label>
                    <select id="priority-filter" class="field-input" x-model="filters.priority" @change="onFilterChange()">
                        <option value="">All priorities</option>
                        <template x-for="p in priorityOptions" :key="p">
                            <option :value="p" x-text="p"></option>
                        </template>
                    </select>
                </div>
                <div class="w-40">
                    <label class="field-label" for="sort-by">Sort by</label>
                    <select id="sort-by" class="field-input" x-model="filters.sort_by" @change="onFilterChange()">
                        <option value="due_date">Due date</option>
                        <option value="start_date">Start date</option>
                        <option value="priority">Priority</option>
                        <option value="status">Status</option>
                        <option value="client_name">Client name</option>
                        <option value="project_name">Project name</option>
                    </select>
                </div>
                <div class="w-36">
                    <label class="field-label" for="sort-dir">Direction</label>
                    <select id="sort-dir" class="field-input" x-model="filters.sort_dir" @change="onFilterChange()">
                        <option value="asc">Ascending</option>
                        <option value="desc">Descending</option>
                    </select>
                </div>
                <button type="button" class="btn btn-ghost" x-show="hasActiveFilters" @click="clearFilters()">
                    Clear filters
                </button>
            </div>

            {{-- Error banner --}}
            <div
                x-show="listError"
                x-cloak
                class="rounded-lg border px-4 py-3 text-sm"
                style="border-color: var(--color-rust-soft); background-color: var(--color-rust-soft); color: var(--color-rust);"
                x-text="listError"
            ></div>

            {{-- Table --}}
            <div class="bg-surface border border-line rounded-xl overflow-hidden">
                <table class="w-full text-sm">
                    <thead class="bg-surface-alt text-ink-soft text-xs uppercase tracking-wide">
                        <tr>
                            <th class="text-left px-4 py-3 font-medium">Project</th>
                            <th class="text-left px-4 py-3 font-medium">Client</th>
                            <th class="text-left px-4 py-3 font-medium">Status</th>
                            <th class="text-left px-4 py-3 font-medium">Priority</th>
                            <th class="text-left px-4 py-3 font-medium">Start</th>
                            <th class="text-left px-4 py-3 font-medium">Due</th>
                            <th class="text-right px-4 py-3 font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-(--color-line)">
                        <template x-if="loading">
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-ink-soft">Loading projects…</td>
                            </tr>
                        </template>

                        <template x-if="!loading && projects.length === 0">
                            <tr>
                                <td colspan="7" class="px-4 py-14 text-center">
                                    <p class="font-display text-base">No projects match yet</p>
                                    <p class="text-ink-soft text-sm mt-1">
                                        <span x-show="hasActiveFilters">Try a different search or clear filters.</span>
                                        <span x-show="!hasActiveFilters">Add your first client project to start tracking it.</span>
                                    </p>
                                </td>
                            </tr>
                        </template>

                        <template x-for="project in projects" :key="project.id">
                            <tr class="hover:bg-surface-alt/60 transition-colors">
                                <td class="px-4 py-3 align-top">
                                    <div class="font-medium text-ink" x-text="project.project_name"></div>
                                    <div class="file-tag text-xs mt-0.5" x-text="fileTag(project.id)"></div>
                                </td>
                                <td class="px-4 py-3 align-top text-ink-soft" x-text="project.client_name"></td>
                                <td class="px-4 py-3 align-top">
                                    <span class="badge" :class="statusBadgeClass(project.status)" x-text="project.status"></span>
                                </td>
                                <td class="px-4 py-3 align-top">
                                    <span class="badge" :class="priorityBadgeClass(project.priority)" x-text="project.priority"></span>
                                </td>
                                <td class="px-4 py-3 align-top font-mono text-xs text-ink-soft" x-text="formatDate(project.start_date)"></td>
                                <td class="px-4 py-3 align-top font-mono text-xs text-ink-soft" x-text="formatDate(project.due_date)"></td>
                                <td class="px-4 py-3 align-top text-right whitespace-nowrap">
                                    <button type="button" class="btn btn-ghost px-2.5 py-1 text-xs" @click="openEditDrawer(project)">Edit</button>
                                    <button type="button" class="btn btn-danger px-2.5 py-1 text-xs ml-1.5" @click="confirmDelete(project)">Delete</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </main>
    </div>

    {{-- Create / edit drawer --}}
    <div class="fixed inset-0 z-40" x-show="drawerOpen" x-cloak>
        <div
            class="fixed inset-0 bg-(--color-ink)/40"
            x-show="drawerOpen"
            x-transition:enter="transition-opacity ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeDrawer()"
        ></div>

        <aside
            class="fixed right-0 top-0 h-full w-full max-w-md bg-surface shadow-2xl flex flex-col"
            x-show="drawerOpen"
            x-transition:enter="transition-transform ease-out duration-200"
            x-transition:enter-start="translate-x-full"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition-transform ease-in duration-150"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="translate-x-full"
            @keydown.escape.window="closeDrawer()"
        >
            <form class="flex h-full flex-col" @submit.prevent="submitForm()">
                <div class="flex items-center justify-between border-b border-line px-6 py-4">
                    <h2 class="font-display text-lg font-semibold" x-text="drawerMode === 'create' ? 'New project' : 'Edit project'"></h2>
                    <button type="button" class="text-ink-soft hover:text-ink" @click="closeDrawer()" aria-label="Close">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-5">
                            <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                        </svg>
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto px-6 py-5 space-y-4">
                    <div>
                        <label class="field-label" for="client_name">Client name</label>
                        <input id="client_name" type="text" class="field-input" x-model="form.client_name" maxlength="255">
                        <p class="field-error" x-show="fieldError('client_name')" x-text="fieldError('client_name')"></p>
                    </div>

                    <div>
                        <label class="field-label" for="project_name">Project name</label>
                        <input id="project_name" type="text" class="field-input" x-model="form.project_name" maxlength="255">
                        <p class="field-error" x-show="fieldError('project_name')" x-text="fieldError('project_name')"></p>
                    </div>

                    <div>
                        <label class="field-label" for="description">Description</label>
                        <textarea id="description" rows="3" class="field-input" x-model="form.description" maxlength="5000"></textarea>
                        <p class="field-error" x-show="fieldError('description')" x-text="fieldError('description')"></p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="field-label" for="status">Status</label>
                            <select id="status" class="field-input" x-model="form.status">
                                <template x-for="s in statusOptions" :key="s">
                                    <option :value="s" x-text="s"></option>
                                </template>
                            </select>
                            <p class="field-error" x-show="fieldError('status')" x-text="fieldError('status')"></p>
                        </div>
                        <div>
                            <label class="field-label" for="priority">Priority</label>
                            <select id="priority" class="field-input" x-model="form.priority">
                                <template x-for="p in priorityOptions" :key="p">
                                    <option :value="p" x-text="p"></option>
                                </template>
                            </select>
                            <p class="field-error" x-show="fieldError('priority')" x-text="fieldError('priority')"></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="field-label" for="start_date">Start date</label>
                            <input id="start_date" type="date" class="field-input" x-model="form.start_date">
                            <p class="field-error" x-show="fieldError('start_date')" x-text="fieldError('start_date')"></p>
                        </div>
                        <div>
                            <label class="field-label" for="due_date">Due date</label>
                            <input id="due_date" type="date" class="field-input" x-model="form.due_date">
                            <p class="field-error" x-show="fieldError('due_date')" x-text="fieldError('due_date')"></p>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 border-t border-line px-6 py-4">
                    <button type="button" class="btn btn-ghost" @click="closeDrawer()" :disabled="savingForm">Cancel</button>
                    <button type="submit" class="btn btn-primary" :disabled="savingForm">
                        <span x-show="!savingForm" x-text="drawerMode === 'create' ? 'Create project' : 'Save changes'"></span>
                        <span x-show="savingForm" x-cloak>Saving…</span>
                    </button>
                </div>
            </form>
        </aside>
    </div>

    {{-- Delete confirmation --}}
    <div class="fixed inset-0 z-50 flex items-center justify-center p-4" x-show="deleteTarget" x-cloak>
        <div class="fixed inset-0 bg-(--color-ink)/40" @click="cancelDelete()"></div>
        <div
            class="relative w-full max-w-sm rounded-xl bg-surface border border-line shadow-2xl p-6"
            x-show="deleteTarget"
            x-transition:enter="transition ease-out duration-150"
            x-transition:enter-start="opacity-0 scale-95"
            x-transition:enter-end="opacity-100 scale-100"
        >
            <h3 class="font-display text-lg font-semibold">Delete this project?</h3>
            <p class="text-sm text-ink-soft mt-2">
                <span x-text="deleteTarget?.project_name"></span> for
                <span x-text="deleteTarget?.client_name"></span> will be permanently removed. This can't be undone.
            </p>
            <div class="flex justify-end gap-2 mt-5">
                <button type="button" class="btn btn-ghost" @click="cancelDelete()" :disabled="deleting">Cancel</button>
                <button type="button" class="btn btn-danger" @click="deleteProject()" :disabled="deleting">
                    <span x-show="!deleting">Delete project</span>
                    <span x-show="deleting" x-cloak>Deleting…</span>
                </button>
            </div>
        </div>
    </div>

    {{-- Toast --}}
    <div
        class="fixed bottom-5 right-5 z-50 max-w-sm rounded-lg border px-4 py-3 text-sm shadow-lg"
        x-show="toast.visible"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 translate-y-2"
        x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        :style="toast.tone === 'error'
            ? 'border-color: var(--color-rust-soft); background-color: var(--color-surface); color: var(--color-rust);'
            : 'border-color: var(--color-line); background-color: var(--color-surface); color: var(--color-ink);'"
        x-text="toast.message"
    ></div>

</body>
</html>
