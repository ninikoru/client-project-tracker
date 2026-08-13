export const STATUS_OPTIONS = [
    "Planning",
    "In Progress",
    "On Hold",
    "Completed",
];
export const PRIORITY_OPTIONS = ["Low", "Medium", "High"];

const API_BASE = "/api/projects";

const emptyForm = () => ({
    client_name: "",
    project_name: "",
    description: "",
    status: "Planning",
    priority: "Medium",
    start_date: "",
    due_date: "",
});

// Parse "YYYY-MM-DD" as a local date, not UTC - avoids new Date() shifting the day by one.
function parseIsoDate(value) {
    if (!value) return null;
    const [year, month, day] = value.split("-").map(Number);
    return new Date(year, month - 1, day);
}

function formatDisplayDate(value) {
    const date = parseIsoDate(value);
    if (!date) return "—";
    return date.toLocaleDateString("en-US", {
        month: "short",
        day: "numeric",
        year: "numeric",
    });
}

const STATUS_BADGE_CLASSES = {
    Planning: "bg-status-planning-soft text-status-planning",
    "In Progress": "bg-status-progress-soft text-status-progress",
    "On Hold": "bg-status-hold-soft text-status-hold",
    Completed: "bg-status-completed-soft text-status-completed",
};

const PRIORITY_BADGE_CLASSES = {
    Low: "bg-priority-low-soft text-priority-low",
    Medium: "bg-priority-medium-soft text-priority-medium",
    High: "bg-priority-high-soft text-priority-high",
};

function debounce(fn, delay) {
    let timer = null;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), delay);
    };
}

export function projectTracker() {
    return {
        // --- list state ---
        projects: [],
        loading: true,
        listError: "",
        filters: {
            search: "",
            status: "",
            priority: "",
            sort_by: "due_date",
            sort_dir: "asc",
        },
        statusOptions: STATUS_OPTIONS,
        priorityOptions: PRIORITY_OPTIONS,

        // --- drawer / form state ---
        drawerOpen: false,
        drawerMode: "create", // 'create' | 'edit'
        editingId: null,
        form: emptyForm(),
        formErrors: {},
        savingForm: false,

        // --- delete confirmation ---
        deleteTarget: null,
        deleting: false,

        // --- toast ---
        toast: { message: "", tone: "success", visible: false },
        toastTimer: null,

        init() {
            this.debouncedFetch = debounce(() => this.fetchProjects(), 350);
            this.fetchProjects();
        },

        fileTag(id) {
            return `PRJ-${String(id).padStart(3, "0")}`;
        },

        formatDate(value) {
            return formatDisplayDate(value);
        },

        statusBadgeClass(status) {
            return (
                STATUS_BADGE_CLASSES[status] ?? "bg-surface-alt text-ink-soft"
            );
        },

        priorityBadgeClass(priority) {
            return (
                PRIORITY_BADGE_CLASSES[priority] ??
                "bg-surface-alt text-ink-soft"
            );
        },

        onSearchInput() {
            this.debouncedFetch();
        },

        onFilterChange() {
            this.fetchProjects();
        },

        clearFilters() {
            this.filters = {
                search: "",
                status: "",
                priority: "",
                sort_by: "due_date",
                sort_dir: "asc",
            };
            this.fetchProjects();
        },

        get hasActiveFilters() {
            return Boolean(
                this.filters.search ||
                this.filters.status ||
                this.filters.priority,
            );
        },

        buildQuery() {
            const params = new URLSearchParams();
            const { search, status, priority, sort_by, sort_dir } =
                this.filters;
            if (search) params.set("search", search);
            if (status) params.set("status", status);
            if (priority) params.set("priority", priority);
            if (sort_by) params.set("sort_by", sort_by);
            if (sort_dir) params.set("sort_dir", sort_dir);
            const qs = params.toString();
            return qs ? `?${qs}` : "";
        },

        async fetchProjects() {
            this.loading = true;
            this.listError = "";
            try {
                const res = await fetch(`${API_BASE}${this.buildQuery()}`, {
                    headers: { Accept: "application/json" },
                });
                if (!res.ok) throw new Error("request_failed");
                const json = await res.json();
                this.projects = json.data ?? [];
            } catch (e) {
                this.listError =
                    "Couldn't load projects. Check that the API is running and try again.";
            } finally {
                this.loading = false;
            }
        },

        openCreateDrawer() {
            this.drawerMode = "create";
            this.editingId = null;
            this.form = emptyForm();
            this.formErrors = {};
            this.drawerOpen = true;
        },

        openEditDrawer(project) {
            this.drawerMode = "edit";
            this.editingId = project.id;
            this.form = {
                client_name: project.client_name,
                project_name: project.project_name,
                description: project.description ?? "",
                status: project.status,
                priority: project.priority,
                start_date: project.start_date,
                due_date: project.due_date,
            };
            this.formErrors = {};
            this.drawerOpen = true;
        },

        closeDrawer() {
            if (this.savingForm) return;
            this.drawerOpen = false;
        },

        fieldError(field) {
            return this.formErrors?.[field]?.[0] ?? "";
        },

        async submitForm() {
            this.savingForm = true;
            this.formErrors = {};

            const isEdit = this.drawerMode === "edit";
            const url = isEdit ? `${API_BASE}/${this.editingId}` : API_BASE;
            const method = isEdit ? "PUT" : "POST";

            try {
                const res = await fetch(url, {
                    method,
                    headers: {
                        Accept: "application/json",
                        "Content-Type": "application/json",
                    },
                    body: JSON.stringify(this.form),
                });

                if (res.status === 422) {
                    const json = await res.json();
                    this.formErrors = json.errors ?? {};
                    this.showToast(
                        "Couldn't save project — check the highlighted fields.",
                        "error",
                    );
                    return;
                }

                if (res.status === 404) {
                    this.showToast(
                        "That project no longer exists. Refreshing the list.",
                        "error",
                    );
                    this.drawerOpen = false;
                    await this.fetchProjects();
                    return;
                }

                if (!res.ok) throw new Error("request_failed");

                this.drawerOpen = false;
                this.showToast(
                    isEdit ? "Project updated." : "Project created.",
                    "success",
                );
                await this.fetchProjects();
            } catch (e) {
                this.showToast("Couldn't save project. Try again.", "error");
            } finally {
                this.savingForm = false;
            }
        },

        confirmDelete(project) {
            this.deleteTarget = project;
        },

        cancelDelete() {
            if (this.deleting) return;
            this.deleteTarget = null;
        },

        async deleteProject() {
            if (!this.deleteTarget) return;
            this.deleting = true;
            try {
                const res = await fetch(`${API_BASE}/${this.deleteTarget.id}`, {
                    method: "DELETE",
                    headers: { Accept: "application/json" },
                });
                if (!res.ok && res.status !== 404)
                    throw new Error("request_failed");

                this.showToast("Project deleted.", "success");
                this.deleteTarget = null;
                await this.fetchProjects();
            } catch (e) {
                this.showToast("Couldn't delete project. Try again.", "error");
            } finally {
                this.deleting = false;
            }
        },

        showToast(message, tone = "success") {
            clearTimeout(this.toastTimer);
            this.toast = { message, tone, visible: true };
            this.toastTimer = setTimeout(() => {
                this.toast.visible = false;
            }, 3200);
        },
    };
}
