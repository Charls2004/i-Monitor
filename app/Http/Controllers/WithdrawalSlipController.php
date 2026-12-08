<?php

namespace App\Http\Controllers;

use App\Models\DriverVehicleAssignment;
use App\Models\Department;
use App\Models\ActivityLog;
use App\Models\FuelStaffAsset;
use App\Models\FuelRecord;
use App\Models\FuelWithdrawalSlip;
use App\Models\FuelWithdrawalSlipRevision;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\RequestEditedNotificationService;
use App\Services\FuelDepartmentRouter;
use App\Services\FuelDriverDirectory;
use App\Services\FuelWorkflowNotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rules\File;

class WithdrawalSlipController extends FuelController
{
    /**
     * Return the vehicles assigned to a given driver (for AJAX).
     */
    public function driverVehicles(Request $request, User $driver)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['department_head', 'admin', 'fuel_staff', 'driver'])
            || ($user->hasRole('driver') && (int) $user->user_id !== (int) $driver->user_id)) {
            abort(403);
        }

        if ($driver->role !== 'driver') {
            abort(422, 'User is not a driver.');
        }

        $vehicleIds = DriverVehicleAssignment::where('user_id', $driver->user_id)
            ->pluck('vehicle_id')
            ->toArray();

        $vehicles = Vehicle::whereIn('vehicle_id', $vehicleIds)
            ->orderBy('plate_number')
            ->get(['vehicle_id', 'plate_number', 'engine_number', 'chassis_number', 'body_number', 'department', 'status', 'remarks', 'vehicle_type', 'specific_vehicle_type'])
            ->reject(fn (Vehicle $vehicle) => $vehicle->tripTicketRestriction() === 'Unserviceable')
            ->map(function (Vehicle $v) {
                $identifier = $v->fuel_identifier ?? $v->plate_number ?? $v->engine_number ?? $v->chassis_number ?? 'Vehicle #'.$v->vehicle_id;
                $type = $v->specific_vehicle_type ?: ucwords(str_replace('_', ' ', (string) $v->vehicle_type));

                return [
                'id'         => $v->vehicle_id,
                'identifier' => $identifier,
                'display'    => $type ? $identifier.' - '.$type : $identifier,
                'department' => $v->department ?: 'Unassigned',
                'is_driver_assigned' => true,
                'restriction' => $v->tripTicketRestriction(),
                ];
            })->values();

        return response()->json($vehicles);
    }

    public function departmentVehicles(Request $request, Department $department)
    {
        $user = $request->user();
        if (! $user->hasAnyRole(['department_head', 'admin', 'fuel_staff'])) abort(403);
        if ($user->hasRole('department_head') && $user->department_id) {
            $department = Department::find($user->department_id) ?? $department;
        }
        $driverId = $request->query('driver_id');
        $assignedVehicleIds = collect();
        if (filled($driverId)) {
            $driver = User::query()->whereKey($driverId)->where('role', 'driver')->first();
            abort_unless($driver, 422, 'Select a valid driver.');
            $assignedVehicleIds = DriverVehicleAssignment::query()
                ->where('user_id', $driver->user_id)->pluck('vehicle_id');
        }
        $departments = Department::query()->get(['department_id', 'name']);
        $vehicles = Vehicle::query()->get()->reject(fn (Vehicle $vehicle) => $vehicle->tripTicketRestriction() === 'Unserviceable')->sortBy(function (Vehicle $vehicle) use ($department, $departments, $assignedVehicleIds): string {
            $ownerId = $this->matchingDepartmentId($vehicle->department, $departments);
            $assigned = $assignedVehicleIds->contains($vehicle->vehicle_id);
            return sprintf('%d|%s|%s', $assigned ? 0 : ($ownerId === $department->department_id ? 1 : 2),
                $assigned ? '' : mb_strtolower(trim((string) $vehicle->department)), mb_strtolower($vehicle->fuel_identifier));
        })->values();
        return response()->json(
            $vehicles
                ->map(function (Vehicle $vehicle) use ($department, $departments, $assignedVehicleIds) {
                    $identifier = $vehicle->fuel_identifier ?? $vehicle->plate_number ?? $vehicle->engine_number ?? 'Vehicle #'.$vehicle->vehicle_id;
                    $type = $vehicle->specific_vehicle_type ?: ucwords(str_replace('_', ' ', (string) $vehicle->vehicle_type));

                    return [
                    'id' => $vehicle->vehicle_id,
                    'identifier' => $identifier,
                    'display' => $type ? $identifier.' - '.$type : $identifier,
                    'department' => $vehicle->department ?: 'Unassigned',
                    'department_id' => $this->matchingDepartmentId($vehicle->department, $departments),
                    'is_requesting_department' => $this->matchingDepartmentId($vehicle->department, $departments) === $department->department_id,
                    'is_driver_assigned' => $assignedVehicleIds->contains($vehicle->vehicle_id),
                    'restriction' => $vehicle->tripTicketRestriction(),
                    ];
                })->values()
        );
    }
    /**
     * Show the withdrawal slip form and list.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->hasRole('driver')) {
            $myVehicleIds = DriverVehicleAssignment::where('user_id', $user->user_id)
                ->pluck('vehicle_id')
                ->toArray();

            $managedAssets = Vehicle::whereIn('vehicle_id', $myVehicleIds)
                ->orderBy('plate_number')
                ->get();
        } elseif ($user->hasRole('department_head')) {
            $managedAssets = Vehicle::where('department', $user->department)
                ->orderBy('plate_number')
                ->get();
        } else {
            $managedAssets = $this->managedVehiclesQuery($request)
                ->get()
                ->sortBy(fn ($v) => $v->fuel_identifier)
                ->values();
        }

        // Dropdown options
        $savedChargedTo = FuelWithdrawalSlip::whereNotNull('charged_to')
            ->distinct()->pluck('charged_to')->filter()->unique()->values()->toArray();
        $savedDrivers = FuelWithdrawalSlip::whereNotNull('driver_name')
            ->distinct()->pluck('driver_name')->filter()->unique()->values()->toArray();
        $chargedToOptions   = collect(array_merge(['M.O'], $savedChargedTo))->unique()->sort()->values()->toArray();
        $driverOptions      = collect($savedDrivers)->unique()->sort()->values()->toArray();

        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');
        $status = in_array($request->input('ws_status'), ['pending_dept_head', 'pending_staff', 'approved', 'declined'], true)
            ? $request->input('ws_status')
            : 'pending_staff';
        $slipFilter = $status === 'approved' && in_array($request->input('ws_slip_filter'), ['awaiting', 'created'], true)
            ? $request->input('ws_slip_filter')
            : 'all';

        $query = FuelWithdrawalSlip::query()->standalone()->active()
            ->with(['fuelRecord', 'creator', 'departmentHead', 'createdBy', 'homeDepartment', 'requestingDepartment', 'vehicle']);

        // Department Heads retain approved slips in their working list until
        // Fuel Staff converts them into a linked fuel record. Other roles keep
        // using the dedicated Approved Slips screen for completed requests.
        if ($user->hasRole('department_head')) {
            $query->where(function ($statusQuery): void {
                $statusQuery->where('status', '!=', 'approved')
                    ->orWhere(function ($approvedQuery): void {
                        $approvedQuery->where('status', 'approved')
                            ->whereNull('fuel_record_id');
                    });
            });
        } elseif (! $user->hasRole('driver') && $status !== 'approved') {
            $query->where('status', '!=', 'approved');
        }

        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('department_head')) {
            $deptUserIds = User::where('department', $user->department)->pluck('user_id')->toArray();
            $query->where(function ($departmentQuery) use ($user, $deptUserIds): void {
                $departmentQuery->where('created_by', $user->user_id)
                    ->orWhereIn('user_id', $deptUserIds);
                if ($user->department_id) {
                    $departmentQuery->orWhere('requesting_department_id', $user->department_id);
                }
            });
        }

        $statusCountQuery = clone $query;
        if ($user->hasAnyRole(['admin', 'fuel_staff'])) {
            $statusCountQuery->where('status', '!=', 'approved');
        }

        $statusCounts = app(\App\Services\SidebarCounts::class)
            ->withdrawalStatusCounts($statusCountQuery, $user);
        if ($user->hasAnyRole(['driver', 'department_head'])) {
            $statusCounts['pending_staff'] += $statusCounts['pending_dept_head'];
        }

        match ($status) {
            'pending_dept_head' => $query->where(function ($statusQuery): void {
                $statusQuery->where('status', 'pending_dept_head')
                    ->orWhere(function ($legacyQuery): void {
                        $legacyQuery->where('status', 'pending')
                            ->whereHas('creator', fn ($creatorQuery) => $creatorQuery->where('role', 'driver'));
                    });
            }),
            'pending_staff' => $user->hasAnyRole(['driver', 'department_head'])
                ? $query->whereIn('status', ['pending', 'pending_dept_head', 'pending_staff'])
                : $query->where(function ($statusQuery): void {
                    $statusQuery->where('status', 'pending_staff')
                        ->orWhere(function ($legacyQuery): void {
                            $legacyQuery->where('status', 'pending')
                                ->whereDoesntHave('creator', fn ($creatorQuery) => $creatorQuery->where('role', 'driver'));
                        });
                }),
            'approved' => $query->availableForRecord(),
            'declined' => $query->whereIn('status', ['declined', 'rejected']),
            default => null,
        };

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name',  'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('slip_number',  'like', "%{$search}%");
            });
        }

        if ($status === 'approved') {
            match ($slipFilter) {
                'awaiting' => $query->whereNull('quantity'),
                'created' => $query->whereNotNull('quantity'),
                default => null,
            };
        }

        match ($sort) {
            'oldest'      => $query->oldest(),
            'slip_number' => $query->orderBy('slip_number'),
            'driver'      => $query->orderBy('driver_name'),
            default       => $query->latest(),
        };

        $recentSlips = $query->orderBy('fuel_withdrawal_slip_id', 'desc')->paginate(10)->withQueryString();

        // Drivers list for the "New Slip" modal (non-driver roles only)
        $selectableDrivers = collect();
        $selectableDepartmentHeads = collect();
        if ($user->hasAnyRole(['department_head', 'admin', 'fuel_staff'])) {
            $selectableDrivers = User::where('role', 'driver')
                ->where('is_active', true)
                ->orderByRaw('CASE WHEN department_id = ? THEN 0 ELSE 1 END', [$user->department_id ?: 0])
                ->orderBy('department')->orderBy('name')
                ->get(['user_id', 'name', 'department', 'department_id']);
        }

        $selectableDepartmentHeads = User::query()
            ->where('is_active', true)
            ->where('role', 'department_head')
            ->when(
                $user->hasAnyRole(['driver', 'department_head']),
                fn ($query) => $query->where('department', $user->department),
            )
            ->orderBy('department')->orderBy('name')
            ->get(['user_id', 'name', 'department', 'department_id']);

        $departmentHeadMap = $selectableDepartmentHeads
            ->groupBy('department')
            ->map(fn ($heads) => $heads->map(fn (User $head) => [
                'user_id' => $head->user_id,
                'name' => $head->name,
                'department' => $head->department,
                'department_id' => $head->department_id,
            ])->values()->all());
        $driverDepartmentMap = $selectableDrivers->pluck('department', 'user_id');

        return view('fuel.withdrawal-slip.index', [
            'managedAssets'       => $managedAssets,
            'chargedToOptions'    => $chargedToOptions,
            'driverOptions'       => $driverOptions,
            'recentSlips'         => $recentSlips,
            'staffName'           => $user->name,
            'today'               => now()->format('Y-m-d'),
            'wsSearch'            => $search,
            'wsSort'              => $sort,
            'wsStatus'            => $status,
            'wsSlipFilter'        => $slipFilter,
            'statusCounts'        => $statusCounts,
            'selectableDrivers'   => $selectableDrivers,
            'selectableDepartmentHeads' => $selectableDepartmentHeads,
            'departmentHeadMap'   => $departmentHeadMap,
            'driverDepartmentMap' => $driverDepartmentMap,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'groupedDrivers' => app(FuelDriverDirectory::class)->groupedFor($user->department_id),
        ]);
    }

    /**
     * Save a withdrawal slip.
     */
    public function store(Request $request)
    {
        // Drivers may only submit requests for their own department. Replace
        // the client value so a modified form cannot route to another one.
        if ($request->user()->hasAnyRole(['driver', 'department_head'])) {
            $request->merge([
                'requesting_department_id' => $request->user()->department_id,
            ]);
        }

        $validated = $request->validate([
            'date'        => ['required', 'date'],
            'charged_to'  => ['nullable', 'string', 'max:255'],
            'driver_name' => ['required', 'string', 'max:255'],
            'plate_number'=> ['required', 'string', 'max:255'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,vehicle_id'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'quantity'    => ['nullable', 'numeric', 'min:0.01'],
            'unit'        => ['nullable', 'in:LITERS'],
            'particulars' => ['nullable', 'in:XCS,DIESEL'],
            'passenger_name' => ['required', 'string', 'max:255'],
            'destinations' => ['required', 'string', 'max:2000'],
            'purpose'     => ['required', 'string', 'max:1000'],
            'outside_lgu' => ['sometimes', 'boolean'],
            'mayor_request_document' => [
                'exclude_unless:outside_lgu,1',
                $request->boolean('outside_lgu') ? 'required' : 'nullable',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(10 * 1024),
            ],
            'driver_id'   => ['nullable', 'integer', 'exists:users,user_id'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'requesting_department_id' => ['nullable', 'integer', 'exists:departments,department_id'],
            ...$this->driverSectionRules(),
        ], $this->mayorRequestValidationMessages());
        $validated = $this->partBAllowedWhenDriverPresent($request, $validated);

        $user = $request->user();
        $targetDriver = $user->hasRole('driver') ? $user : null;

        if (! $user->hasRole('driver')) {
            $targetDriver = User::where('user_id', $validated['driver_id'] ?? null)
                ->where('role', 'driver')->where('is_active', true)->first();

            if (! $targetDriver) {
                return back()->withInput()->withErrors(['driver_id' => 'Please select an active driver.']);
            }

        }

        $validated['driver_name'] = $targetDriver->name;
        $selectedVehicle = $this->selectedVehicle($validated);
        if ($user->hasRole('driver') && (
            ($selectedVehicle && ! DriverVehicleAssignment::query()
                ->where('user_id', $user->user_id)->where('vehicle_id', $selectedVehicle->vehicle_id)->exists())
            || (! $selectedVehicle && DriverVehicleAssignment::query()->where('user_id', $user->user_id)->exists())
        )) {
            throw ValidationException::withMessages(['plate_number' => 'Select one of your assigned vehicles.']);
        }
        $creatorRole = $user->currentRole();
        $selectedHead = $user->hasRole('department_head')
            ? $user
            : ($user->hasAnyRole(['admin', 'fuel_staff']) && ($validated['department_head_id'] ?? null)
                ? User::find($validated['department_head_id'])
                : null);
        $requestingDepartmentId = $user->hasAnyRole(['driver', 'department_head'])
            ? (int) $user->department_id
            : (int) (($validated['requesting_department_id'] ?? null)
                ?: $selectedHead?->department_id ?: $user->department_id ?: $targetDriver->department_id);
        if (! $requestingDepartmentId) {
            throw ValidationException::withMessages(['requesting_department_id' => 'Select a requesting department.']);
        }
        if (! $user->hasAnyRole(['driver', 'department_head']) && (int) $targetDriver->department_id !== $requestingDepartmentId) {
            throw ValidationException::withMessages(['driver_id' => 'Select a driver registered in the requesting department.']);
        }
        if ($user->hasAnyRole(['admin', 'fuel_staff']) && isset($validated['department_head_id'])) {
            if ($selectedHead && (int) $selectedHead->department_id !== $requestingDepartmentId) {
                throw ValidationException::withMessages(['department_head_id' => 'The selected Department Head is not in the requesting department.']);
            }
        }
        $eligibleHeads = app(FuelDepartmentRouter::class)->eligibleHeads($requestingDepartmentId, $user->user_id, $targetDriver->user_id);
        if ($user->hasRole('driver')) {
            $selectedHead = $eligibleHeads->first();
        }

        if ($user->hasRole('driver')) {
            $status = 'pending_dept_head';
        } elseif ($user->hasRole('department_head')) {
            $status = 'pending_staff';
        } else {
            $status = 'approved';
        }

        $mayorRequestFile = $request->boolean('outside_lgu') ? $request->file('mayor_request_document') : null;
        $slipAttributes = [
            ...$validated,
            'outside_lgu' => $request->boolean('outside_lgu'),
            'mayor_request_document_path' => $mayorRequestFile?->store('trip-ticket-mayor-requests', 'local'),
            'mayor_request_document_name' => $mayorRequestFile?->getClientOriginalName(),
            'mayor_request_document_mime' => $mayorRequestFile?->getMimeType(),
            'mayor_request_document_size' => $mayorRequestFile?->getSize(),
            'mayor_request_document_uploaded_by' => $mayorRequestFile ? $user->user_id : null,
            'mayor_request_document_uploaded_at' => $mayorRequestFile ? now() : null,
            'issued_by' => $user->name,
            'approved_by' => $status === 'approved' ? $this->fuelStaffApproverName(null, $user) : null,
            'user_id'   => $targetDriver?->user_id ?? $user->user_id,
            'dept_head_id' => $selectedHead?->user_id,
            'created_by' => $user->user_id,
            'created_by_role' => $creatorRole,
            'status'    => $status,
            'driver_home_department_id' => $targetDriver->department_id,
            'vehicle_id' => $selectedVehicle?->vehicle_id,
            'vehicle_department_id' => $this->vehicleDepartmentId($selectedVehicle),
            'requesting_department_id' => $requestingDepartmentId,
            'admin_fallback' => $status === 'pending_dept_head' && $eligibleHeads->isEmpty(),
        ];

        $slip = $this->createSlipWithUniqueNumber($slipAttributes);

        $this->logFuelActivity(
            'withdrawal_slip_create',
            "Created withdrawal slip #{$slip->slip_number}"
        );

        app(FuelWorkflowNotificationService::class)->created($slip);
        $message = match ($status) {
            'pending_dept_head' => $slip->admin_fallback
                ? 'Withdrawal slip submitted to Admin because no eligible Department Head is available.'
                : 'Withdrawal slip submitted to the requesting Department Head for approval.',
            'pending_staff' => 'Withdrawal slip submitted to Fuel Staff for approval.',
            default => 'Withdrawal slip created and approved.',
        };

        if ($request->has('print') && $slip->isApproved()) {
            return redirect()->route('fuel.withdrawal-slip.print', $slip->fuel_withdrawal_slip_id)
                ->with('success', 'Withdrawal slip saved. Ready to print.');
        }

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', $message)
            ->with('ticket_download_id', $slip->getKey());
    }

    /**
     * Department Head approves a withdrawal slip.
     */
    public function deptHeadApprove(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['department_head', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        if (! $user->hasRole('admin')) {
            $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
            abort_unless(
                $withdrawalSlip->isPendingDeptHead(),
                422,
                'This withdrawal slip is not awaiting department head approval.'
            );

            // A department head cannot approve a slip they filed themselves.
            if ((int) $withdrawalSlip->user_id === (int) $user->user_id
                || (int) $withdrawalSlip->created_by === (int) $user->user_id) {
                abort(403, 'You cannot approve a withdrawal slip that you created yourself.');
            }
            abort_unless(
                app(FuelDepartmentRouter::class)->eligibleHeads(
                    $withdrawalSlip->requesting_department_id,
                    $withdrawalSlip->created_by,
                    $withdrawalSlip->user_id,
                )->contains('user_id', $user->user_id),
                403,
                'You are not an eligible reviewer for this withdrawal slip.'
            );
        }

        $withdrawalSlip->update([
            'status'                => 'pending_staff',
            'dept_head_id'          => $user->user_id,
            'dept_head_approved_at' => now(),
            'resubmitted_at'        => null,
        ]);

        app(FuelWorkflowNotificationService::class)->stageOneApproved($withdrawalSlip->fresh(), $user);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_dept_approve', "Department Head approved withdrawal slip #{$slipNumber}");

        return back()->with('success', "Withdrawal slip #{$slipNumber} approved and forwarded to Fuel Staff.");
    }

    /**
     * Fuel Staff approves a pending withdrawal slip.
     */
    public function approve(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['fuel_staff', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        abort_unless(
            $withdrawalSlip->isPendingStaff(),
            422,
            'This withdrawal slip is not awaiting fuel staff approval.'
        );

        $withdrawalSlip->update([
            'status'      => 'approved',
            'approved_by' => $this->fuelStaffApproverName($withdrawalSlip, $user),
            'resubmitted_at' => null,
        ]);

        if ($user->hasRole('fuel_staff')) {
            $vehicle = Vehicle::query()
                ->where('plate_number', $withdrawalSlip->plate_number)
                ->orWhere('engine_number', $withdrawalSlip->plate_number)
                ->orWhere('serial_number', $withdrawalSlip->plate_number)
                ->orWhere('body_number', $withdrawalSlip->plate_number)
                ->first();

            if ($vehicle) {
                FuelStaffAsset::firstOrCreate(
                    [
                        'user_id' => $user->user_id,
                        'vehicle_id' => $vehicle->vehicle_id,
                    ],
                    ['assigned_by_user_id' => $user->user_id],
                );
            }
        }

        app(FuelWorkflowNotificationService::class)->final($withdrawalSlip->fresh(), 'approved', $user);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_approve', "Approved withdrawal slip #{$slipNumber}");

        return redirect()->route('fuel.withdrawal-slip.issue-fuel', $withdrawalSlip)
            ->with('success', "Trip ticket #{$slipNumber} approved. Enter the fuel amount for the withdrawal slip.");
    }

    public function issueFuel(FuelWithdrawalSlip $withdrawalSlip)
    {
        abort_unless($withdrawalSlip->isApproved(), 403, 'Approve the trip ticket before issuing fuel.');
        abort_if($withdrawalSlip->isUsedInRecord(), 422, 'This ticket is already linked to a fuel record.');

        return view('fuel.withdrawal-slip.issue-fuel', ['slip' => $withdrawalSlip]);
    }

    public function saveFuelIssue(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'particulars' => ['required', 'in:XCS,DIESEL'],
        ]);

        DB::transaction(function () use ($withdrawalSlip, $validated): void {
            $slip = FuelWithdrawalSlip::query()->whereKey($withdrawalSlip->getKey())->lockForUpdate()->firstOrFail();
            abort_unless($slip->isApproved(), 422, 'This trip ticket is not approved.');
            abort_if($slip->isUsedInRecord(), 422, 'This ticket is already linked to a fuel record.');
            $slip->update($validated + ['unit' => 'LITERS', 'charged_to' => 'M.O']);
        });

        $this->logFuelActivity('withdrawal_slip_fuel_issue', "Entered fuel for withdrawal slip #{$withdrawalSlip->slip_number}");

        return redirect()->route('fuel.withdrawal-slip.fuel-slip.print', $withdrawalSlip)
            ->with('auto_print', true);
    }

    public function printFuelSlip(FuelWithdrawalSlip $withdrawalSlip)
    {
        abort_unless($withdrawalSlip->isApproved() && $withdrawalSlip->quantity !== null, 403,
            'Enter the fuel amount before printing the withdrawal slip.');

        return view('fuel.withdrawal-slip.fuel-slip-print', [
            'slip' => $withdrawalSlip,
            'quantityWords' => $this->fuelQuantityWords((float) $withdrawalSlip->quantity),
        ]);
    }

    private function fuelQuantityWords(float $quantity): string
    {
        $ones = ['', 'ONE', 'TWO', 'THREE', 'FOUR', 'FIVE', 'SIX', 'SEVEN', 'EIGHT', 'NINE',
            'TEN', 'ELEVEN', 'TWELVE', 'THIRTEEN', 'FOURTEEN', 'FIFTEEN', 'SIXTEEN', 'SEVENTEEN', 'EIGHTEEN', 'NINETEEN'];
        $tens = ['', '', 'TWENTY', 'THIRTY', 'FORTY', 'FIFTY', 'SIXTY', 'SEVENTY', 'EIGHTY', 'NINETY'];
        $spell = function (int $number) use (&$spell, $ones, $tens): string {
            if ($number < 20) return $ones[$number];
            if ($number < 100) return $tens[intdiv($number, 10)].($number % 10 ? ' '.$ones[$number % 10] : '');
            if ($number < 1000) return $ones[intdiv($number, 100)].' HUNDRED'.($number % 100 ? ' '.$spell($number % 100) : '');
            return $spell(intdiv($number, 1000)).' THOUSAND'.($number % 1000 ? ' '.$spell($number % 1000) : '');
        };
        $whole = (int) floor($quantity);
        $cents = (int) round(($quantity - $whole) * 100);

        return ($whole ? $spell($whole) : 'ZERO').($cents ? sprintf(' AND %02d/100', $cents) : '');
    }

    /**
     * Decline a withdrawal slip with required feedback.
     */
    public function decline(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['department_head', 'fuel_staff', 'admin'])) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'feedback' => ['required', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($request, $user, $validated, $withdrawalSlip): void {
            $lockedSlip = FuelWithdrawalSlip::query()
                ->whereKey($withdrawalSlip->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($user->hasRole('department_head')) {
                $this->ensureCanAccessWithdrawalSlip($request, $lockedSlip);
                abort_unless(
                    $lockedSlip->isPendingDeptHead(),
                    422,
                    'This withdrawal slip cannot be declined at this stage.'
                );
            } else {
                abort_unless(
                    $lockedSlip->isPendingStaff(),
                    422,
                    'This withdrawal slip cannot be declined at this stage.'
                );
            }

            $lockedSlip->update([
                'status' => 'declined',
                'feedback' => $validated['feedback'],
                'declined_by' => $user->user_id,
                'declined_by_role' => $user->currentRole(),
                'declined_at' => now(),
                'resubmitted_at' => null,
            ]);
        });

        $withdrawalSlip->refresh();

        app(FuelWorkflowNotificationService::class)->final($withdrawalSlip, 'declined', $user);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_decline', "Declined withdrawal slip #{$slipNumber}");

        return back()->with('success', "Withdrawal slip #{$slipNumber} declined with feedback provided.");
    }

    /**
     * Edit form / data for a withdrawal slip.
     */
    public function edit(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_if($request->user()->hasRole('driver'), 403, 'Drivers may edit only their assigned trip details.');
        abort_if($request->user()->hasRole('fuel_staff'), 403, 'Fuel Staff cannot edit submitted trip tickets.');

        if ($withdrawalSlip->isApproved() || $withdrawalSlip->status === 'approved') {
            abort(403, 'Approved withdrawal slips cannot be edited.');
        }

        if ($withdrawalSlip->isDeclined()) {
            $this->ensureCanResubmitDeclinedSlip($request, $withdrawalSlip);
        }

        return view('fuel.withdrawal-slip.edit', [
            'slip' => $withdrawalSlip,
        ]);
    }

    /**
     * Update withdrawal slip details.
     */
    public function update(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_if($request->user()->hasRole('driver'), 403, 'Drivers may edit only their assigned trip details.');
        abort_if($request->user()->hasRole('fuel_staff'), 403, 'Fuel Staff cannot edit submitted trip tickets.');

        if ($withdrawalSlip->isApproved() || $withdrawalSlip->status === 'approved') {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['message' => 'Approved withdrawal slips cannot be edited.'], 403);
            }
            abort(403, 'Approved withdrawal slips cannot be edited.');
        }

        if ($withdrawalSlip->isDeclined()) {
            $this->ensureCanResubmitDeclinedSlip($request, $withdrawalSlip);
        }

        // These values are system-controlled for every role.
        $request->merge([
            'slip_number' => $withdrawalSlip->slip_number,
            'charged_to' => $withdrawalSlip->charged_to,
            'particulars' => $withdrawalSlip->particulars,
        ]);

        if ($request->user()->hasRole('driver')) {
            $request->merge([
                'requesting_department_id' => $request->user()->department_id,
            ]);
        }

        $validated = $request->validate([
            'slip_number' => ['nullable', 'string', 'max:50'],
            'date'        => ['required', 'date'],
            'charged_to'  => ['nullable', 'string', 'max:255'],
            'driver_name' => ['required', 'string', 'max:255'],
            'plate_number'=> ['required', 'string', 'max:255'],
            'approved_by' => ['nullable', 'string', 'max:255'],
            'quantity'    => ['nullable', 'numeric', 'min:0.01'],
            'unit'        => ['nullable', 'in:LITERS'],
            'particulars' => ['nullable', 'in:XCS,DIESEL'],
            'passenger_name' => ['required', 'string', 'max:255'],
            'destinations' => ['required', 'string', 'max:2000'],
            'purpose'     => ['required', 'string', 'max:1000'],
            'outside_lgu' => ['sometimes', 'boolean'],
            'mayor_request_document_remove' => ['sometimes', 'boolean'],
            'mayor_request_document' => [
                'exclude_unless:outside_lgu,1',
                $request->boolean('outside_lgu')
                    && (! $withdrawalSlip->mayor_request_document_path || $request->boolean('mayor_request_document_remove'))
                    ? 'required'
                    : 'nullable',
                File::types(['pdf', 'jpg', 'jpeg', 'png'])->max(10 * 1024),
            ],
            'driver_id'   => ['nullable', 'integer', 'exists:users,user_id'],
            'department_head_id' => ['nullable', 'integer', 'exists:users,user_id'],
            'resubmit_declined' => ['sometimes', 'boolean'],
            'vehicle_id' => ['nullable', 'integer', 'exists:vehicles,vehicle_id'],
            'requesting_department_id' => ['nullable', 'integer', 'exists:departments,department_id'],
            ...$this->driverSectionRules(),
        ], $this->mayorRequestValidationMessages());
        $validated = $this->partBAllowedWhenDriverPresent($request, $validated);

        $requestedDeclinedResubmission = $request->boolean('resubmit_declined');
        $previousVehicleDepartmentId = null;
        $previousMayorRequestPath = $withdrawalSlip->mayor_request_document_path;

        DB::transaction(function () use ($withdrawalSlip, $validated, $request, $requestedDeclinedResubmission, &$previousVehicleDepartmentId): void {
            $lockedSlip = FuelWithdrawalSlip::query()
                ->whereKey($withdrawalSlip->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $previousVehicleDepartmentId = $lockedSlip->vehicle_department_id;

            if ($lockedSlip->isApproved()) {
                abort(403, 'Approved withdrawal slips cannot be edited.');
            }

            $user = $request->user();
            $isDeclinedResubmission = $lockedSlip->isDeclined();

            if (($requestedDeclinedResubmission || $withdrawalSlip->isDeclined()) && ! $isDeclinedResubmission) {
                throw ValidationException::withMessages([
                    'status' => 'This declined withdrawal slip has already been resubmitted.',
                ]);
            }

            if ($isDeclinedResubmission) {
                $this->ensureCanResubmitDeclinedSlip($request, $lockedSlip);
            }

            // Fuel Staff may correct request details, but must not reassign the
            // original date, driver, vehicle, or department routing.
            $staffEditIdentityLocked = $user->hasRole('fuel_staff');
            $routingIsLocked = $lockedSlip->isDepartmentHeadLocked() || $staffEditIdentityLocked;
            $targetDriver = $lockedSlip->creator;

            if ($routingIsLocked || $isDeclinedResubmission || $user->hasRole('driver')) {
                $targetDriver = $lockedSlip->creator;
            } elseif ($validated['driver_id'] ?? null) {
                $targetDriver = User::query()
                    ->whereKey($validated['driver_id'])
                    ->where('role', 'driver')
                    ->where('is_active', true)
                    ->first();

                if (! $targetDriver) {
                    throw ValidationException::withMessages(['driver_id' => 'Select an active driver.']);
                }

            }

            if (! $targetDriver) {
                throw ValidationException::withMessages(['driver_id' => 'The request owner could not be determined.']);
            }

            $requestingDepartmentId = $routingIsLocked
                ? (int) ($lockedSlip->requesting_department_id ?: $targetDriver->department_id)
                : (int) (($validated['requesting_department_id'] ?? null)
                    ?: $lockedSlip->requesting_department_id ?: $targetDriver->department_id);
            if (! $routingIsLocked && ! $user->hasRole('driver') && (int) $targetDriver->department_id !== $requestingDepartmentId) {
                throw ValidationException::withMessages(['driver_id' => 'Select a driver registered in the requesting department.']);
            }
            $eligibleHeads = app(FuelDepartmentRouter::class)->eligibleHeads($requestingDepartmentId, $lockedSlip->created_by, $targetDriver->user_id);
            $viewerMayChooseHead = ! $lockedSlip->isDepartmentHeadLocked()
                && $user->hasAnyRole(['admin', 'fuel_staff']);
            $selectedHead = null;
            if ($lockedSlip->isDepartmentHeadLocked() && $lockedSlip->dept_head_id) {
                $selectedHead = User::find($lockedSlip->dept_head_id);
            }
            if ($viewerMayChooseHead && ($validated['department_head_id'] ?? null)) {
                $selectedHead = $eligibleHeads->firstWhere('user_id', (int) $validated['department_head_id']);
                if (! $selectedHead) {
                    throw ValidationException::withMessages(['department_head_id' => 'The selected department head is not an eligible reviewer for the requesting department.']);
                }
            }
            if (! $selectedHead && $lockedSlip->dept_head_id) {
                $selectedHead = $eligibleHeads->firstWhere('user_id', (int) $lockedSlip->dept_head_id);
            }
            $selectedHead ??= $eligibleHeads->first();

            $original = $lockedSlip->getOriginal();
            $updateData = collect($validated)->except([
                'driver_id', 'department_head_id', 'resubmit_declined',
                'mayor_request_document', 'mayor_request_document_remove',
            ])->all();
            $updateData['outside_lgu'] = $request->boolean('outside_lgu');
            if ($request->boolean('outside_lgu') && $request->hasFile('mayor_request_document')) {
                $mayorRequestFile = $request->file('mayor_request_document');
                $updateData['mayor_request_document_path'] = $mayorRequestFile->store('trip-ticket-mayor-requests', 'local');
                $updateData['mayor_request_document_name'] = $mayorRequestFile->getClientOriginalName();
                $updateData['mayor_request_document_mime'] = $mayorRequestFile->getMimeType();
                $updateData['mayor_request_document_size'] = $mayorRequestFile->getSize();
                $updateData['mayor_request_document_uploaded_by'] = $user->user_id;
                $updateData['mayor_request_document_uploaded_at'] = now();
            } elseif (! $request->boolean('outside_lgu')) {
                $updateData['mayor_request_document_path'] = null;
                $updateData['mayor_request_document_name'] = null;
                $updateData['mayor_request_document_mime'] = null;
                $updateData['mayor_request_document_size'] = null;
                $updateData['mayor_request_document_uploaded_by'] = null;
                $updateData['mayor_request_document_uploaded_at'] = null;
            }
            $updateData['user_id'] = $targetDriver->user_id;
            $updateData['driver_name'] = $targetDriver->name;
            $updateData['driver_home_department_id'] = $targetDriver->department_id;
            $updateData['requesting_department_id'] = $requestingDepartmentId;
            $updateData['admin_fallback'] = $eligibleHeads->isEmpty();
            $updateData['dept_head_id'] = $selectedHead?->user_id;

            if ($staffEditIdentityLocked) {
                $updateData['date'] = $lockedSlip->date;
                $updateData['plate_number'] = $lockedSlip->plate_number;
            }

            $plateChanged = $updateData['plate_number'] !== $lockedSlip->plate_number;
            $selectedVehicle = $staffEditIdentityLocked
                ? $lockedSlip->vehicle
                : $this->selectedVehicle($updateData);
            if ($user->hasRole('driver') && (
                ($selectedVehicle && ! DriverVehicleAssignment::query()
                    ->where('user_id', $user->user_id)->where('vehicle_id', $selectedVehicle->vehicle_id)->exists())
                || (! $selectedVehicle && DriverVehicleAssignment::query()->where('user_id', $user->user_id)->exists())
            )) {
                throw ValidationException::withMessages(['plate_number' => 'Select one of your assigned vehicles.']);
            }
            $updateData['vehicle_id'] = $selectedVehicle?->vehicle_id ?: ($plateChanged ? null : $lockedSlip->vehicle_id);
            $updateData['vehicle_department_id'] = $selectedVehicle
                ? $this->vehicleDepartmentId($selectedVehicle)
                : ($plateChanged ? null : $lockedSlip->vehicle_department_id);

            if ($isDeclinedResubmission) {
                $updateData['slip_number'] = $lockedSlip->slip_number;
                $updateData['status'] = $user->hasRole('department_head')
                    ? 'pending_staff'
                    : 'pending_dept_head';
                $updateData['resubmitted_at'] = now();
                $updateData['revision_count'] = $lockedSlip->revision_count + 1;
                $updateData['approved_by'] = null;

                if ($user->hasRole('department_head')) {
                    $updateData['dept_head_id'] = $user->user_id;
                    $updateData['dept_head_approved_at'] = now();
                } else {
                    $updateData['dept_head_approved_at'] = null;
                }
            }

            $nextRevision = (int) ($updateData['revision_count'] ?? $lockedSlip->revision_count);
            $lockedSlip->update($updateData);
            if ($isDeclinedResubmission) {
                FuelWithdrawalSlipRevision::create([
                    'fuel_withdrawal_slip_id' => $lockedSlip->getKey(),
                    'revision_number' => $nextRevision,
                    'edited_by' => $user->user_id,
                    'before_data' => $original,
                    'after_data' => $lockedSlip->fresh()->getAttributes(),
                ]);
            }
            $lockedSlip->unsetRelation('creator');
            app(RequestEditedNotificationService::class)->notifyFuel($lockedSlip, $request->user(), $original);
        });

        $withdrawalSlip->refresh();
        if ($previousMayorRequestPath && $previousMayorRequestPath !== $withdrawalSlip->mayor_request_document_path) {
            Storage::disk('local')->delete($previousMayorRequestPath);
        }
        if ((int) $withdrawalSlip->vehicle_department_id !== (int) $previousVehicleDepartmentId) {
            app(FuelWorkflowNotificationService::class)->vehicleDepartmentChanged($withdrawalSlip, $request->user());
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_update', "Updated withdrawal slip #{$slipNumber}");

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Withdrawal slip #{$slipNumber} updated.",
                'slip'    => $withdrawalSlip->fresh(),
            ]);
        }

        return redirect()->route('fuel.withdrawal-slip.index')->with('success', "Withdrawal slip #{$slipNumber} updated.");
    }

    public function updateDriverSection(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        Gate::authorize('updateDriverSection', $withdrawalSlip);
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_if($withdrawalSlip->isDeclined(), 422, 'Locked: this ticket was declined. Your Department Head must correct and resubmit it first.');
        abort_if($withdrawalSlip->isUsedInRecord(), 422, 'Locked: this ticket is already linked to a Fuel Record.');

        $validated = $request->validate($this->driverSectionRules(driverOnly: true));

        DB::transaction(function () use ($request, $withdrawalSlip, $validated): void {
            $lockedSlip = FuelWithdrawalSlip::query()->whereKey($withdrawalSlip->getKey())->lockForUpdate()->firstOrFail();
            abort_unless((int) $lockedSlip->user_id === (int) $request->user()->user_id, 403, 'You are not authorized to edit this trip ticket.');
            abort_if($lockedSlip->isDeclined(), 422, 'Locked: this ticket was declined. Your Department Head must correct and resubmit it first.');
            abort_if($lockedSlip->isUsedInRecord() || FuelRecord::where('slip_id', $lockedSlip->getKey())->exists(), 422,
                'Locked: this ticket is already linked to a Fuel Record.');
            $lockedSlip->update($validated);
        });

        $this->logFuelActivity('trip_ticket_driver_section_update', "Updated Part B of trip ticket #{$withdrawalSlip->slip_number}");

        return redirect()->route('fuel.withdrawal-slip.index')->with('success', 'Your trip details were saved.');
    }

    private function ensureCanResubmitDeclinedSlip(Request $request, FuelWithdrawalSlip $slip): void
    {
        $user = $request->user();

        if (! $user->hasAnyRole(['driver', 'department_head'])) {
            abort(403, 'Only the owning driver or their department head may edit a declined withdrawal slip.');
        }

        if ($user->hasRole('department_head')) {
            $requestingDepartmentId = $slip->requesting_department_id ?: $slip->creator?->department_id;
            abort_unless(
                (int) $slip->created_by === (int) $user->user_id
                    || ($slip->created_by_role === 'driver'
                        && (int) $requestingDepartmentId === (int) $user->department_id),
                403,
                'Only the department head who made this request or the driver\'s department head may edit it.'
            );
        }

        $this->ensureCanAccessWithdrawalSlip($request, $slip);
    }

    private function driverSectionRules(bool $driverOnly = false): array
    {
        $allowedFields = $driverOnly
            ? FuelWithdrawalSlip::DRIVER_EDITABLE_FIELDS
            : FuelWithdrawalSlip::DRIVER_SECTION_FIELDS;
        $rules = [];
        foreach (['time_departure_office', 'time_issued_office', 'time_departure_from', 'time_arrival_office'] as $field) {
            if (in_array($field, $allowedFields, true)) $rules[$field] = ['nullable', 'date_format:H:i'];
        }
        foreach (['approx_distance', 'gas_balance_a', 'gas_issued_b', 'gas_purchased_c',
            'gas_used_d', 'gas_ending_e', 'gear_oil', 'lube_oil', 'grease',
            'speedo_begin', 'speedo_end', 'speedo_distance'] as $field) {
            if (in_array($field, $allowedFields, true)) $rules[$field] = ['nullable', 'numeric', 'min:0'];
        }
        if (in_array('trip_remarks', $allowedFields, true)) $rules['trip_remarks'] = ['nullable', 'string', 'max:2000'];

        return $rules;
    }

    private function mayorRequestValidationMessages(): array
    {
        return [
            'mayor_request_document.required' => 'Upload the request document signed by the Mayor.',
            'mayor_request_document.file' => 'Only PDF, JPG, or PNG files are allowed.',
            'mayor_request_document.mimes' => 'Only PDF, JPG, or PNG files are allowed.',
            'mayor_request_document.extensions' => 'Only PDF, JPG, or PNG files are allowed.',
            'mayor_request_document.max' => 'This file is more than 10 MB. Choose a smaller file.',
            'mayor_request_document.uploaded' => 'This file is more than 10 MB. Choose a smaller file.',
        ];
    }

    private function partBAllowedWhenDriverPresent(Request $request, array $validated): array
    {
        if (! $request->isMethod('post')
            || ! $request->user()->hasAnyRole(['admin', 'department_head', 'fuel_staff'])
            || $request->boolean('driver_present')) {
            return $validated;
        }

        foreach (FuelWithdrawalSlip::DRIVER_SECTION_FIELDS as $field) {
            unset($validated[$field]);
        }

        return $validated;
    }

    private function selectedVehicle(array $data): ?Vehicle
    {
        $vehicle = ! empty($data['vehicle_id'])
            ? Vehicle::find($data['vehicle_id'])
            : Vehicle::query()->where('plate_number', $data['plate_number'])
                ->orWhere('engine_number', $data['plate_number'])
                ->orWhere('serial_number', $data['plate_number'])
                ->orWhere('body_number', $data['plate_number'])->first();

        if (! empty($data['vehicle_id']) && $vehicle?->fuel_identifier !== $data['plate_number']) {
            throw ValidationException::withMessages(['plate_number' => 'The selected vehicle does not match its plate number.']);
        }

        if ($vehicle?->tripTicketRestriction()) {
            throw ValidationException::withMessages(['plate_number' => 'This vehicle is '.$vehicle->tripTicketRestriction().' and cannot be selected for a trip ticket.']);
        }

        return $vehicle;
    }

    private function vehicleDepartmentId(?Vehicle $vehicle): ?int
    {
        if (! $vehicle || blank($vehicle->department)) return null;

        return $this->matchingDepartmentId($vehicle->department, Department::query()->get(['department_id', 'name']));
    }

    private function matchingDepartmentId(?string $name, $departments): ?int
    {
        $needle = mb_strtolower(trim((string) $name));
        if ($needle === '') return null;
        $exact = $departments->first(fn (Department $department) => mb_strtolower(trim($department->name)) === $needle);
        if ($exact) return $exact->department_id;

        $prefixMatches = $departments->filter(function (Department $department) use ($needle): bool {
            $candidate = mb_strtolower(trim($department->name));
            return str_starts_with($needle, $candidate.' ') || str_starts_with($candidate, $needle.' ');
        });

        return $prefixMatches->count() === 1 ? $prefixMatches->first()->department_id : null;
    }

    private function nextSlipNumber(): string
    {
        $highestNumber = FuelWithdrawalSlip::query()
            ->whereNotNull('slip_number')
            ->pluck('slip_number')
            ->filter(fn ($number) => is_numeric($number))
            ->map(fn ($number) => (int) $number)
            ->max() ?? 0;

        return str_pad((string) ($highestNumber + 1), 4, '0', STR_PAD_LEFT);
    }

    /**
     * Assign the final number only during insertion. The database unique index
     * is the final concurrency guard; a simultaneous collision is retried in a
     * fresh transaction with the newly observed highest number.
     */
    private function createSlipWithUniqueNumber(array $attributes): FuelWithdrawalSlip
    {
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            try {
                return DB::transaction(function () use ($attributes): FuelWithdrawalSlip {
                    return FuelWithdrawalSlip::create([
                        ...$attributes,
                        'slip_number' => $this->nextSlipNumber(),
                    ]);
                });
            } catch (QueryException $exception) {
                $isSlipNumberCollision = str_contains(strtolower($exception->getMessage()), 'slip_number')
                    && str_contains(strtolower($exception->getMessage()), 'unique');

                if (! $isSlipNumberCollision || $attempt === 5) {
                    throw $exception;
                }
            }
        }

        throw ValidationException::withMessages([
            'slip_number' => 'A unique withdrawal slip number could not be generated. Please submit again.',
        ]);
    }

    private function resolveDepartmentHead(
        ?string $department,
        ?int $savedHeadId,
        ?int $submittedHeadId,
        bool $mayChoose,
    ): User {
        if (! $department) {
            throw ValidationException::withMessages([
                'department_head_id' => 'The selected driver does not have a department.',
            ]);
        }

        $headQuery = User::query()
            ->where('department', $department)
            ->where('role', 'department_head');

        if ($mayChoose && $submittedHeadId) {
            $submitted = (clone $headQuery)
                ->where('is_active', true)
                ->whereKey($submittedHeadId)
                ->first();

            if (! $submitted) {
                throw ValidationException::withMessages([
                    'department_head_id' => 'The selected department head does not belong to the request department.',
                ]);
            }

            return $submitted;
        }

        if ($savedHeadId) {
            $saved = (clone $headQuery)->whereKey($savedHeadId)->first();
            if ($saved) {
                return $saved;
            }
        }

        $firstActive = (clone $headQuery)
            ->where('is_active', true)
            ->orderBy('name')
            ->first();

        if (! $firstActive) {
            throw ValidationException::withMessages([
                'department_head_id' => "No department head is assigned to {$department}.",
            ]);
        }

        return $firstActive;
    }

    public function review(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        return view('fuel.withdrawal-slip.review', [
            'slip' => $withdrawalSlip->load(['creator', 'departmentHead', 'homeDepartment', 'requestingDepartment']),
        ]);
    }

    public function print(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_if($request->user()->hasRole('driver'), 403, 'Get the trip ticket from the person who created the request.');

        $withdrawalSlip->load([
            'homeDepartment',
            'requestingDepartment',
            'departmentHead',
            'creator',
            'createdBy',
        ]);

        $notedByName = $this->notedDepartmentHeadName($withdrawalSlip);

        return view('fuel.withdrawal-slip.print', [
            'slip' => $withdrawalSlip,
            'notedByName' => $notedByName,
        ]);
    }

    public function download(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_if($request->user()->hasRole('driver'), 403, 'Get the trip ticket from the person who created the request.');

        $withdrawalSlip->load(['homeDepartment', 'requestingDepartment', 'departmentHead', 'creator', 'createdBy']);
        $reference = $withdrawalSlip->slip_number ?: str_pad((string) $withdrawalSlip->getKey(), 4, '0', STR_PAD_LEFT);

        return Pdf::loadView('fuel.withdrawal-slip.download', [
            'slip' => $withdrawalSlip,
            'notedByName' => $this->notedDepartmentHeadName($withdrawalSlip),
        ])->setPaper('a4', 'portrait')->download("driver-trip-ticket-{$reference}.pdf");
    }

    public function mayorRequestDocument(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);
        abort_unless($withdrawalSlip->outside_lgu, 404);
        $path = $withdrawalSlip->mayor_request_document_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response(
            $path,
            $withdrawalSlip->mayor_request_document_name
                ?: 'mayor-signed-request-'.($withdrawalSlip->slip_number ?: $withdrawalSlip->getKey()).'.'.pathinfo($path, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff']
        );
    }

    private function fuelStaffApproverName(?FuelWithdrawalSlip $slip = null, ?User $actor = null): ?string
    {
        if ($actor?->hasRole('fuel_staff')) {
            return $actor->name;
        }

        if ($slip && filled($slip->approved_by)) {
            $savedApprover = User::query()
                ->where('name', $slip->approved_by)
                ->first();
            if ($savedApprover?->hasRole('fuel_staff')) {
                return $savedApprover->name;
            }
            // Preserve imported/legacy Fuel Staff labels unless the saved
            // value resolves to a known non-Fuel-Staff account such as Admin.
            if (! $savedApprover) {
                return $slip->approved_by;
            }
        }

        if ($slip) {
            $slipNumber = $slip->slip_number ?: $slip->getKey();
            $approvalLog = ActivityLog::query()
                ->with('user')
                ->where('action', 'withdrawal_slip_approve')
                ->where('description', 'like', "%#{$slipNumber}%")
                ->whereHas('user', fn ($query) => $query->where('role', 'fuel_staff'))
                ->latest('created_at')
                ->latest('activity_id')
                ->first();
            if ($approvalLog?->user) {
                return $approvalLog->user->name;
            }

            $slip->loadMissing('createdBy');
            if ($slip->createdBy?->hasRole('fuel_staff')) {
                return $slip->createdBy->name;
            }

            $vehicle = Vehicle::query()
                ->where('plate_number', $slip->plate_number)
                ->orWhere('engine_number', $slip->plate_number)
                ->orWhere('serial_number', $slip->plate_number)
                ->orWhere('body_number', $slip->plate_number)
                ->first();
            $assignedFuelStaff = $vehicle?->managingFuelStaff()
                ->where('users.role', 'fuel_staff')
                ->where('users.is_active', true)
                ->orderBy('users.user_id')
                ->first();
            if ($assignedFuelStaff) {
                return $assignedFuelStaff->name;
            }
        }

        return User::query()
            ->where('role', 'fuel_staff')
            ->where('is_active', true)
            ->orderBy('user_id')
            ->value('name');
    }

    private function notedDepartmentHeadName(FuelWithdrawalSlip $slip): ?string
    {
        $slip->loadMissing(['createdBy', 'departmentHead']);

        if ($slip->createdBy?->hasRole('department_head')) {
            return $slip->createdBy->name;
        }

        if ($slip->departmentHead?->hasRole('department_head')) {
            return $slip->departmentHead->name;
        }

        if (! $slip->requesting_department_id) {
            return null;
        }

        return User::query()
            ->where('department_id', $slip->requesting_department_id)
            ->where('is_active', true)
            ->where('role', 'department_head')
            ->orderBy('user_id')
            ->value('name');
    }

    public function destroy(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        if ($withdrawalSlip->isUsedInRecord()) {
            return redirect()->route('fuel.withdrawal-slip.index')
                ->with('error', 'Cannot delete a slip that has already been used in a fuel record.');
        }

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $mayorRequestPath = $withdrawalSlip->mayor_request_document_path;
        $withdrawalSlip->delete();
        if ($mayorRequestPath) {
            Storage::disk('local')->delete($mayorRequestPath);
        }

        $this->logFuelActivity('withdrawal_slip_delete', "Deleted withdrawal slip #{$slipNumber}");

        return redirect()->route('fuel.withdrawal-slip.index')
            ->with('success', "Withdrawal slip #{$slipNumber} has been deleted.");
    }

    public function archive(Request $request, FuelWithdrawalSlip $withdrawalSlip)
    {
        $this->ensureCanAccessWithdrawalSlip($request, $withdrawalSlip);

        $withdrawalSlip->update(['is_archived' => true]);

        $slipNumber = $withdrawalSlip->slip_number ?? $withdrawalSlip->fuel_withdrawal_slip_id;
        $this->logFuelActivity('withdrawal_slip_archive', "Archived withdrawal slip #{$slipNumber}");

        return redirect()->back()
            ->with('success', "Withdrawal slip #{$slipNumber} has been archived.");
    }

    public function archived(Request $request)
    {
        $search = $request->input('ws_search', '');
        $sort   = $request->input('ws_sort', 'latest');

        $query = FuelWithdrawalSlip::query()->standalone()->archived()->with(['fuelRecord', 'creator']);

        $user = $request->user();
        if ($user->hasRole('driver')) {
            $query->where('user_id', $user->user_id);
        } elseif ($user->hasRole('department_head')) {
            $deptUserIds = User::where('department', $user->department)->pluck('user_id')->toArray();
            $query->whereIn('user_id', $deptUserIds);
        }

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('driver_name',  'like', "%{$search}%")
                  ->orWhere('plate_number', 'like', "%{$search}%")
                  ->orWhere('slip_number',  'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest'      => $query->oldest(),
            'slip_number' => $query->orderBy('slip_number'),
            'driver'      => $query->orderBy('driver_name'),
            default       => $query->latest(),
        };

        $archivedSlips = $query->paginate(20)->withQueryString();

        return view('fuel.withdrawal-slip.archived', [
            'archivedSlips' => $archivedSlips,
            'wsSearch'      => $search,
            'wsSort'        => $sort,
        ]);
    }

    public function approved(Request $request)
    {
        $request->merge(['ws_status' => 'approved']);

        return $this->index($request);
    }
}
