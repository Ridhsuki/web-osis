<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreDivisionRequest;
use App\Http\Requests\Admin\UpdateDivisionRequest;
use App\Models\Division;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class DivisionController extends Controller
{
    /**
     * Display the list of divisions with member counts in deterministic display order.
     */
    public function index(): Response
    {
        $divisions = Division::query()
            ->withCount('members')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get(['id', 'name', 'sort_order']);

        return Inertia::render('admin/divisions/index', [
            'divisions' => $divisions
                ->map(fn (Division $division): array => [
                    'id' => $division->id,
                    'name' => $division->name,
                    'sort_order' => $division->sort_order,
                    'members_count' => (int) $division->members_count,
                ])
                ->all(),
        ]);
    }

    /**
     * Store a newly created division.
     */
    public function store(StoreDivisionRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $division = Division::query()->create([
                'name' => $validated['name'],
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => 'nama divisi']),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Divisi "%s" berhasil ditambahkan.', $division->name),
        ]);

        return to_route('admin.divisions.index');
    }

    /**
     * Update the specified division.
     */
    public function update(UpdateDivisionRequest $request, Division $division): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $division->update([
                'name' => $validated['name'],
                'sort_order' => (int) $validated['sort_order'],
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'name' => __('validation.unique', ['attribute' => 'nama divisi']),
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Divisi "%s" berhasil diperbarui.', $division->name),
        ]);

        return to_route('admin.divisions.index');
    }

    /**
     * Delete an empty division while enforcing restrictive member-safety checks.
     */
    public function destroy(Division $division): RedirectResponse
    {
        if ($division->members()->exists()) {
            return $this->blockedDeletionResponse($division);
        }

        $divisionName = $division->name;

        try {
            $division->delete();
        } catch (Throwable $exception) {
            if ($exception instanceof QueryException && $this->isForeignKeyConstraintViolation($exception)) {
                return $this->blockedDeletionResponse($division);
            }

            throw $exception;
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => sprintf('Divisi "%s" berhasil dihapus.', $divisionName),
        ]);

        return to_route('admin.divisions.index');
    }

    /**
     * Build the actionable error redirect when a division still owns members.
     */
    private function blockedDeletionResponse(Division $division): RedirectResponse
    {
        $memberCount = $division->members()->count();
        $message = $memberCount > 0
            ? sprintf(
                'Divisi "%s" tidak dapat dihapus karena masih memiliki %d anggota. Pindahkan atau hapus anggota terkait terlebih dahulu.',
                $division->name,
                $memberCount,
            )
            : sprintf(
                'Divisi "%s" tidak dapat dihapus karena masih terhubung dengan data anggota. Pindahkan atau hapus anggota terkait terlebih dahulu.',
                $division->name,
            );

        Inertia::flash('toast', [
            'type' => 'error',
            'message' => $message,
        ]);

        return to_route('admin.divisions.index')->withErrors([
            'division' => $message,
        ]);
    }

    /**
     * Determine whether a query exception represents a foreign key constraint violation.
     */
    private function isForeignKeyConstraintViolation(QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? $exception->getCode());
        $driverCode = isset($exception->errorInfo[1]) ? (int) $exception->errorInfo[1] : null;
        $message = strtoupper($exception->getMessage());

        if ($sqlState !== '23000') {
            return false;
        }

        if ($driverCode === 1451) {
            return true;
        }

        return in_array($driverCode, [19, 787], true)
            && str_contains($message, 'FOREIGN KEY');
    }
}
