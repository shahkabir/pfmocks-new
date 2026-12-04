<?php

namespace App\Http\Controllers\Admin\ColdEmail;

use App\Http\Controllers\Controller;
use App\Models\ColdEmail\ColdEmailRecipient;
use App\Models\ColdEmail\ColdEmailSetting;
use App\Services\ColdEmail\ColdEmailService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\Facades\DataTables;

/** Admin: cold email outreach — upload recipients, switch sending on or off, reset statuses. */
class ColdEmailController extends Controller
{
    public function __construct(private readonly ColdEmailService $service) {}

    public function index()
    {
        return view('admin.cold-email.index', [
            'settings' => ColdEmailSetting::current(),
            'stats'    => $this->service->stats(),
        ]);
    }

    /** DataTables JSON for the recipient list. Passwords are never sent to the browser. */
    public function list(Request $request)
    {
        $query = ColdEmailRecipient::query()
            ->select(['id', 'name', 'email', 'processed_status', 'processed_at', 'attempts', 'last_error', 'unsubscribed_at', 'created_at']);

        match ($request->input('status')) {
            'sent'         => $query->where('processed_status', ColdEmailRecipient::STATUS_SENT),
            'pending'      => $query->due(),
            'failed'       => $query->where('processed_status', ColdEmailRecipient::STATUS_PENDING)
                                ->where('attempts', '>=', ColdEmailRecipient::MAX_ATTEMPTS)->whereNull('unsubscribed_at'),
            'unsubscribed' => $query->whereNotNull('unsubscribed_at'),
            default        => null,
        };

        return DataTables::eloquent($query)
            ->editColumn('processed_status', function (ColdEmailRecipient $r) {
                if ($r->unsubscribed_at) {
                    return '<span class="badge bg-secondary">Unsubscribed</span>';
                }
                if ($r->processed_status === ColdEmailRecipient::STATUS_SENT) {
                    return '<span class="badge bg-success">1 · Sent</span>';
                }
                if ($r->attempts >= ColdEmailRecipient::MAX_ATTEMPTS) {
                    return '<span class="badge bg-danger" title="' . e($r->last_error) . '">0 · Failed</span>';
                }
                $retry = $r->attempts ? ' <small class="text-muted">(' . $r->attempts . ' failed)</small>' : '';
                return '<span class="badge bg-warning text-dark">0 · Pending</span>' . $retry;
            })
            ->editColumn('processed_at', fn (ColdEmailRecipient $r) => $r->processed_at?->format('Y-m-d H:i') ?? '—')
            ->editColumn('created_at', fn (ColdEmailRecipient $r) => $r->created_at?->format('Y-m-d H:i'))
            ->editColumn('last_error', fn (ColdEmailRecipient $r) => e(\Illuminate\Support\Str::limit((string) $r->last_error, 80)))
            ->rawColumns(['processed_status'])
            ->toJson();
    }

    public function upload(Request $request)
    {
        $request->validate([
            'csv' => 'required|file|mimes:csv,txt|max:' . config('csv_import.max_file_size_kb', 10240),
        ]);

        try {
            $s = $this->service->import($request->file('csv'), auth()->id());
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "{$s['imported']} recipient(s) added and created as students.";
        $skipped = array_filter([
            $s['existing_user']     ? "{$s['existing_user']} already had an account" : null,
            $s['already_listed']    ? "{$s['already_listed']} were already in the list" : null,
            $s['duplicate_in_file'] ? "{$s['duplicate_in_file']} were repeated in the file" : null,
            $s['invalid']           ? "{$s['invalid']} had an invalid email or password" : null,
        ]);
        if ($skipped) {
            $message .= ' Skipped: ' . implode(', ', $skipped) . '.';
        }

        return back()->with('success', $message)->with('import_errors', $s['errors']);
    }

    public function toggle(Request $request)
    {
        $data = $request->validate(['enabled' => 'required|boolean']);
        $settings = $this->service->setEnabled((bool) $data['enabled'], auth()->id());

        return back()->with('success', $settings->is_enabled
            ? 'Sending is ON. A batch goes out every 5 minutes.'
            : 'Sending is OFF. No more emails will be sent until you turn it on.');
    }

    public function settings(Request $request)
    {
        $data = $request->validate(['batch_size' => 'required|integer|min:1|max:500']);
        $this->service->setBatchSize((int) $data['batch_size'], auth()->id());

        return back()->with('success', "Batch size set to {$data['batch_size']} emails per run.");
    }

    public function reset()
    {
        $count = $this->service->resetAll();

        return back()->with('success', "All {$count} recipient(s) set back to status 0. "
            . 'They will be emailed again while sending is ON (unsubscribed recipients are skipped).');
    }

    /** A CSV with the expected headings, to fill in. */
    public function sample(): StreamedResponse
    {
        return response()->streamDownload(function () {
            echo "name,email,password\n";
            echo "Jane Doe,jane.doe@example.com,ChangeMe123\n";
        }, 'cold-email-recipients-sample.csv', ['Content-Type' => 'text/csv']);
    }
}
