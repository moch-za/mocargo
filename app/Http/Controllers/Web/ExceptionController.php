<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExceptionController extends Controller
{
    public function __construct(private readonly ExceptionService $exceptionService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $query = ShipmentException::with(['shipment.customer', 'shipment.carrier', 'reporter', 'resolver']);

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn ($q) => $q->where('customer_id', $user->id));
        }

        if ($status = $request->string('status')->trim()->value()) {
            $query->where('status', $status);
        }

        if ($severity = $request->string('severity')->trim()->value()) {
            $query->where('severity', $severity);
        }

        if ($type = $request->string('exception_type')->trim()->value()) {
            $query->where('exception_type', $type);
        }

        $exceptions = $query->latest('detected_at')->paginate(12)->withQueryString();

        return view('exceptions.index', compact('exceptions'));
    }

    public function updateStatus(Request $request, ShipmentException $exception): RedirectResponse
    {
        $this->authorize('manageException', $exception->shipment);

        $validated = $request->validate([
            'status' => ['required', Rule::in(ShipmentException::STATUSES)],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->exceptionService->updateExceptionStatus($exception, $validated, $request->user());

        return back()->with('success', "Exception status updated to {$validated['status']}.");
    }
}
