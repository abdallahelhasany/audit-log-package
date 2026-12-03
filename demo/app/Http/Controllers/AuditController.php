<?php

namespace App\Http\Controllers;

use Abdallah\AuditLog\Facades\AuditLog;
use Abdallah\AuditLog\Models\AuditEntry;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    /** The history of one product, also after the product itself was deleted. */
    public function history(int $id): View
    {
        $entries = AuditEntry::query()
            ->where('auditable_type', (new Product())->getMorphClass())
            ->where('auditable_id', (string) $id)
            ->orderByDesc('id')
            ->get();

        abort_if($entries->isEmpty(), 404);

        $latest = $entries->first(fn (AuditEntry $e) => isset($e->new_values['name']) || isset($e->old_values['name']));
        $name = $latest->new_values['name'] ?? $latest->old_values['name'] ?? "Product #{$id}";

        return view('audit.history', [
            'productId' => $id,
            'productName' => $name,
            'product' => Product::query()->find($id),
            'entries' => $entries,
        ]);
    }

    public function activity(): View
    {
        return view('audit.activity', [
            'entries' => AuditEntry::query()->orderByDesc('id')->limit(60)->get(),
        ]);
    }

    public function integrity(): View
    {
        return view('audit.integrity', [
            'result' => AuditLog::verify(),
            'total' => AuditEntry::query()->count(),
        ]);
    }

    public function actingAs(Request $request): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', 'exists:users,id']]);
        $request->session()->put('acting_as', $data['user_id']);

        return back()->with('status', 'Now acting as '.User::findOrFail($data['user_id'])->name.'.');
    }
}
