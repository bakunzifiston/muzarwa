<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CashAccount;
use App\Models\ContactChannel;
use App\Models\ContactSubmission;
use App\Models\Customer;
use App\Models\EmailRoutingRule;
use App\Models\Employee;
use App\Models\EquityMovement;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\FinancialReport;
use App\Models\FixedAsset;
use App\Models\InventoryRecord;
use App\Models\Loan;
use App\Models\LoanRepayment;
use App\Models\Partner;
use App\Models\Product;
use App\Models\Production;
use App\Models\Sale;
use App\Models\SiteImage;
use App\Models\StorefrontGalleryPhoto;
use App\Models\StorefrontVideo;
use App\Models\Supplier;
use App\Models\SupplierPayment;
use App\Models\User;
use App\Services\SiteSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Multi-select delete for the admin lists.
 *
 * Each resource mirrors the rules of its single-record destroy() action: the same
 * abilities, the same "cannot delete" guards, the same file cleanup. Records that a
 * guard refuses are skipped and reported; everything else is deleted.
 */
class BulkDeleteController extends Controller
{
    private const MAX_IDS = 500;

    /**
     * @return array<string, array{model: class-string, abilities: list<string>, label: string, guard?: \Closure, files?: string, after?: \Closure}>
     */
    private function definitions(): array
    {
        return [
            'sales' => ['model' => Sale::class, 'abilities' => ['record-sales', 'delete-records'], 'label' => 'sale'],
            'productions' => ['model' => Production::class, 'abilities' => ['record-production', 'delete-records'], 'label' => 'production'],
            'inventory-records' => [
                'model' => InventoryRecord::class,
                'abilities' => ['manage-catalog', 'delete-records'],
                'label' => 'inventory record',
                'guard' => fn (InventoryRecord $r) => $r->hasBeenConsumed()
                    ? 'already used in production (it underpins stock-cost history)'
                    : null,
            ],
            'products' => ['model' => Product::class, 'abilities' => ['manage-catalog'], 'label' => 'product', 'files' => 'image_path'],
            'customers' => ['model' => Customer::class, 'abilities' => ['manage-catalog'], 'label' => 'customer'],
            'suppliers' => ['model' => Supplier::class, 'abilities' => ['manage-catalog'], 'label' => 'supplier'],
            'employees' => ['model' => Employee::class, 'abilities' => ['manage-catalog'], 'label' => 'employee', 'files' => 'photo'],
            'expenses' => ['model' => Expense::class, 'abilities' => ['manage-catalog'], 'label' => 'expense'],
            'expense-categories' => [
                'model' => ExpenseCategory::class,
                'abilities' => ['manage-catalog'],
                'label' => 'expense category',
                'guard' => function (ExpenseCategory $c) {
                    $n = $c->expenses()->count();

                    return $n > 0 ? "{$n} expense record(s) are linked to it" : null;
                },
            ],
            'contact-submissions' => ['model' => ContactSubmission::class, 'abilities' => ['manage-catalog'], 'label' => 'submission'],
            'users' => [
                'model' => User::class,
                'abilities' => ['manage-users'],
                'label' => 'user',
                'guard' => fn (User $u) => $u->id === request()->user()->id ? 'you cannot delete your own account' : null,
            ],
            'site-images' => ['model' => SiteImage::class, 'abilities' => ['manage-catalog'], 'label' => 'image', 'files' => 'path'],
            'contact-channels' => [
                'model' => ContactChannel::class,
                'abilities' => ['manage-catalog'],
                'label' => 'contact channel',
                'after' => fn () => app(SiteSettingsService::class)->flush(),
            ],
            'email-routing' => ['model' => EmailRoutingRule::class, 'abilities' => ['manage-catalog'], 'label' => 'routing rule'],
            'gallery-photos' => ['model' => StorefrontGalleryPhoto::class, 'abilities' => ['manage-catalog'], 'label' => 'photo', 'files' => 'image_path'],
            'videos' => ['model' => StorefrontVideo::class, 'abilities' => ['manage-catalog'], 'label' => 'video', 'files' => 'video_path'],
            'partners' => ['model' => Partner::class, 'abilities' => ['manage-catalog'], 'label' => 'partner', 'files' => 'logo_path'],
            'cash-accounts' => ['model' => CashAccount::class, 'abilities' => ['view-analytics'], 'label' => 'cash account'],
            'fixed-assets' => ['model' => FixedAsset::class, 'abilities' => ['view-analytics'], 'label' => 'asset'],
            'loans' => ['model' => Loan::class, 'abilities' => ['view-analytics'], 'label' => 'loan'],
            'loan-repayments' => ['model' => LoanRepayment::class, 'abilities' => ['view-analytics'], 'label' => 'repayment'],
            'equity-movements' => ['model' => EquityMovement::class, 'abilities' => ['view-analytics'], 'label' => 'equity movement'],
            'financial-reports' => ['model' => FinancialReport::class, 'abilities' => ['view-analytics'], 'label' => 'report'],
            'supplier-payments' => ['model' => SupplierPayment::class, 'abilities' => ['view-analytics'], 'label' => 'supplier payment'],
        ];
    }

    public function __invoke(Request $request, string $resource): RedirectResponse
    {
        $def = $this->definitions()[$resource] ?? null;
        abort_if($def === null, 404);

        foreach ($def['abilities'] as $ability) {
            abort_unless($request->user()->can($ability), 403);
        }

        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:'.self::MAX_IDS],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Select at least one record to delete.']);

        /** @var class-string<\Illuminate\Database\Eloquent\Model> $model */
        $model = $def['model'];
        $records = $model::query()->whereKey(array_unique($data['ids']))->get();

        $deleted = 0;
        $skipped = [];
        $payableRecords = [];

        foreach ($records as $record) {
            if (isset($def['guard']) && ($reason = ($def['guard'])($record))) {
                $skipped[] = $this->describe($record).': '.$reason;

                continue;
            }

            // Never let a bulk action remove the last active owner.
            if ($record instanceof User && $record->isOwner()) {
                $remaining = User::where('role', User::ROLE_OWNER)->where('is_active', true)
                    ->whereKeyNot($record->getKey())->count();
                if ($remaining === 0) {
                    $skipped[] = $this->describe($record).': cannot delete the last active owner';

                    continue;
                }
            }

            if (isset($def['files']) && ($path = $record->{$def['files']})) {
                Storage::disk('public')->delete($path);
            }

            if ($record instanceof SupplierPayment && $record->inventoryRecord) {
                $payableRecords[$record->inventory_record_id] = $record->inventoryRecord;
            }

            $record->delete();
            $deleted++;
        }

        foreach ($payableRecords as $inventoryRecord) {
            app(SupplierPaymentController::class)->recalculatePayable($inventoryRecord);
        }

        if ($deleted > 0 && isset($def['after'])) {
            ($def['after'])();
        }

        $redirect = back();
        $label = $def['label'];

        if ($deleted > 0) {
            $redirect->with('status', $deleted.' '.$label.($deleted === 1 ? '' : 's').' deleted.');
        }

        if ($skipped !== []) {
            $redirect->with('warning', count($skipped).' not deleted — '.implode('; ', array_slice($skipped, 0, 5)).(count($skipped) > 5 ? '; …' : ''));
        }

        return $redirect;
    }

    private function describe($record): string
    {
        foreach (['name', 'title', 'label', 'reference', 'item_name'] as $attr) {
            if (! empty($record->{$attr}) && is_string($record->{$attr})) {
                return '"'.$record->{$attr}.'"';
            }
        }

        return '#'.$record->getKey();
    }
}
