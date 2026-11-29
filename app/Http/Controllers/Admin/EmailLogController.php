<?php

namespace App\Http\Controllers\Admin;

use App\Enums\DeliveryStatus;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\NotificationLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Log of booking emails that were sent or failed (§4.4 "Notifications": a record of what was sent).
 */
class EmailLogController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize(Permission::ManageTemplates->value);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(DeliveryStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim((string) ($filters['q'] ?? ''));

        $logs = NotificationLog::query()
            ->with('booking')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
                $query->where(fn (Builder $query) => $query
                    ->where('recipient_email', 'like', $like)
                    ->orWhere('subject', 'like', $like)
                    ->orWhereHas('booking', fn (Builder $booking) => $booking->where('reference', 'like', $like)));
            })
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.email-templates.log', [
            'logs' => $logs,
            'search' => $search,
            'activeStatus' => $filters['status'] ?? null,
            'failedCount' => NotificationLog::where('status', DeliveryStatus::Failed)->count(),
        ]);
    }
}
